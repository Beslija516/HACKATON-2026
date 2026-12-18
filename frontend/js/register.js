import { api } from './api.js';
import { send, signedIn, demo } from './login.js';

export async function show(page, preview) {
    const form = page.querySelector('form');
    const inputs = form.elements;
    const fields = page.querySelector('#fields');
    const add = page.querySelector('#add');
    const button = page.querySelector('button[type=submit]');
    const status = page.querySelector('[role=status]');
    const today = new Date();
    inputs.birth.max = new Date(today - today.getTimezoneOffset()*60000).toISOString().slice(0,10);
    for (const radio of inputs.account_type) {
        radio.onchange = () => page.querySelector('#personal').hidden = false;
    }
    form.onsubmit = event => event.preventDefault();
    let options;
    if (preview) {
        inputs.password.disabled = true;
        inputs.password.closest('label').hidden = true;
        inputs.terms.disabled = true;
        inputs.terms.closest('label').hidden = true;
        button.textContent = 'Preview dashboard →';
        status.textContent = 'Demo · No account will be created';
        options = ['IT','Marketing','Quality testing','Food','Safety'].map((name,i) => ({name,work_field_id:i+1}));
    } else {
        options = await api('/work-fields');
        const terms = await fetch('views/terms.html');
        if (!terms.ok) throw Error('Terms unavailable');
        page.querySelector('#terms-text').innerHTML = await terms.text();
    }
    if (!options.length) throw Error('No fields available');
    const limit = Math.min(3,options.length);
    function refresh() {
        const selected = [...fields.querySelectorAll('select')].map(s => s.value);
        for (const option of fields.querySelectorAll('option')) {
            option.disabled = !!option.value && !option.selected && selected.includes(option.value);
        }
        add.hidden = selected.length >= limit;
    }
    function addField() {
        const row = document.createElement('div');
        row.className = 'work-row';
        row.innerHTML = '<label>Field<select required><option value="">Choose field</option></select></label>' +
            '<label>Years<input type="number" min="0" max="70" required></label>';
        const select = row.querySelector('select');
        for (const field of options) select.add(new Option(field.name,field.work_field_id));
        select.onchange = refresh;
        if (fields.children.length) {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'secondary';
            remove.textContent = 'Remove';
            remove.onclick = () => { row.remove(); refresh(); add.focus(); };
            row.append(remove);
        }
        fields.append(row);
        refresh();
        return select;
    }
    add.onclick = () => addField().focus();
    addField();
    button.disabled = false;
    let created = false;
    form.onsubmit = async event => {
        event.preventDefault();
        if (button.disabled) return;
        if (![inputs.first,inputs.last,inputs.city].every(input => input.value.trim())) {
            status.textContent = 'Enter your first name, last name and city.';
            return;
        }
        if (preview) return demo(inputs.account_type.value === 'company');
        const work_fields = [...fields.children].map(row => ({
            work_field_id: Number(row.querySelector('select').value),
            years: row.querySelector('input').valueAsNumber
        }));
        button.disabled = true;
        status.textContent = 'Saving…';
        try {
            if (!created) {
                await send('/signup', {
                    name: inputs.first.value.trim() + ' ' + inputs.last.value.trim(),
                    email: inputs.email.value.trim(), password: inputs.password.value,
                    accept_terms: inputs.terms.checked, account_type: inputs.account_type.value
                });
                created = true;
                inputs.password.value = '';
                for (const input of form.querySelectorAll('input[name]:not([name=city])')) input.disabled = true;
            }
            await send('/profile', {city:inputs.city.value.trim()}, 'PATCH');
            await send('/profile/work-fields', {work_fields}, 'PUT');
            signedIn();
        } catch (error) {
            if (created) button.textContent = 'Retry profile setup';
            status.textContent = created ? 'Account created. Could not finish your profile.' :
                error instanceof SyntaxError ? 'Registration unavailable.' : error.message;
        } finally {
            button.disabled = false;
        }
    };
}
