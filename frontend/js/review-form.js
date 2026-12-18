import { send } from './login.js';
import { api } from './api.js';

const labels = {
    document_type: 'Document type', holder_name: 'Holder name', document_number: 'Document number',
    issue_date: 'Issue date', expiry_date: 'Expiry date', verified_by: 'Verified by (second signature)'
};

// A person fills in, confirms or rejects one document. saved(contractor) gets the new status.
export function reviewForm(doc, types, saved, draft, reasons = []) {
    const form = document.createElement('form');
    form.innerHTML = '<h3>Review this document</h3><div class="lines"></div><div class="tags"><button type="submit">Save</button></div>' +
        '<label>Reason to reject<input name="reject" maxlength="300" placeholder="For example: not signed"></label>' +
        '<div class="tags"><button type="button" class="secondary" data-reject>Reject document</button><button type="button" class="secondary" data-undo hidden>Undo review</button></div><p role="status"></p>';
    const lines = form.querySelector('.lines');
    const status = form.querySelector('[role=status]');
    const unclear = new Set((doc.reading?.unclear || []).map(item => item.field));
    for (const reason of reasons) unclear.add(reason.field);
    const before = {};

    for (const [field, text] of Object.entries(labels)) {
        const line = document.createElement('div');
        line.innerHTML = '<label><span></span><input></label>';
        line.querySelector('span').textContent = text;
        const input = line.querySelector('input');
        input.name = field;
        if (field.endsWith('_date')) input.type = 'date';
        input.value = before[field] = doc.reading?.[field]?.value ?? '';
        if (field === 'document_type') {
            const list = document.createElement('datalist');
            list.id = 'types-' + doc.upload_id;
            for (const type of Object.keys(types)) list.append(new Option(type, type));
            input.setAttribute('list', list.id);
            line.append(list);
        }
        if ((!doc.reading || unclear.has(field)) && field !== 'document_type' && field !== 'holder_name') {
            check(line, 'absent-' + field, 'Not on this kind of document', false);
        }
        if (doc.reading && unclear.has(field) && before[field]) {
            check(line, 'confirm-' + field, 'Confirm it is fine as it is', (doc.review?.confirmed || []).includes(field));
        }
        if (unclear.has(field)) {
            line.className = 'flagged';
            line.querySelector('span').textContent += ' · Needs review';
            lines.prepend(line);
        } else lines.append(line);
    }
    form.querySelector('[data-undo]').hidden = !doc.review;

    function check(line, name, text, checked) {
        const label = document.createElement('label');
        label.className = 'check';
        const box = document.createElement('input');
        box.type = 'checkbox';
        box.name = name;
        box.checked = checked;
        label.append(box, text);
        line.append(label);
    }
    async function run(action) {
        const buttons = form.querySelectorAll('button');
        buttons.forEach(button => button.disabled = true);
        status.textContent = 'Saving…';
        try {
            await saved(await action());
        } catch (error) {
            status.textContent = error.message;
        } finally {
            buttons.forEach(button => button.disabled = false);
        }
    }
    const url = '/uploads/' + encodeURIComponent(doc.upload_id) + '/review';

    form.onsubmit = event => {
        event.preventDefault();
        const fields = {};
        const confirm = [];
        for (const field of Object.keys(labels)) {
            const value = form.elements[field].value.trim();
            if (form.elements['absent-' + field]?.checked) {
                if (value) {
                    status.textContent = 'Clear the value before marking a field absent.';
                    return;
                }
                fields[field] = null;
            } else if (!doc.reading) fields[field] = value;
            else if (value !== before[field]) fields[field] = value;
            if (form.elements['confirm-' + field]?.checked) confirm.push(field);
        }
        if (!Object.keys(fields).length && !confirm.length) {
            status.textContent = 'Enter a correction or reject the document with a reason.';
            return;
        }
        run(() => draft ? draft({ fields, confirm }) : send(url, { fields, confirm }));
    };
    form.querySelector('[data-reject]').onclick = () => {
        const reject = form.elements.reject.value.trim();
        if (!reject) status.textContent = 'Write a reason first.';
        else run(() => draft ? draft({ reject }) : send(url, { reject }));
    };
    form.querySelector('[data-undo]').onclick = () => run(() => draft ? draft(null) : api(url, { method: 'DELETE' }));
    return form;
}
