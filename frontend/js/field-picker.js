import { api } from './api.js';

// A dropdown of the fixed fields of work. People can only pick, not type their own.
// Put picker.element in a label. picker.value is the chosen work_field_id, or ''.
export function fieldPicker(chosen) {
    const element = document.createElement('select');
    element.required = true;
    element.add(new Option('Choose a field', ''));
    if (chosen) element.add(new Option(chosen.name, chosen.work_field_id, true, true));
    api('/work-fields').then(fields => {
        for (const field of fields) {
            if (field.work_field_id !== chosen?.work_field_id) element.add(new Option(field.name, field.work_field_id));
        }
    }).catch(() => { element.options[0].textContent = 'Could not load fields. Reload the page.'; });
    return { element, input: element, get value() { return element.value && Number(element.value); } };
}

// Up to 3 rows of field and years. rows.values() is what PUT /profile/work-fields needs.
export function fieldRows(container, add, chosen = []) {
    const rows = [];
    function addRow(field) {
        const picker = fieldPicker(field);
        const element = document.createElement('div');
        element.className = 'work-row';
        element.innerHTML = '<label>Field</label><label>Years<input type="number" min="0" max="70" required></label>';
        element.querySelector('label').append(picker.element);
        const years = element.querySelector('[type=number]');
        if (field) years.value = field.years;
        const row = { picker, years };
        if (rows.length) {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'secondary';
            remove.textContent = 'Remove';
            remove.onclick = () => {
                rows.splice(rows.indexOf(row), 1);
                element.remove();
                add.hidden = false;
                add.focus();
            };
            element.append(remove);
        }
        rows.push(row);
        container.append(element);
        add.hidden = rows.length >= 3;
        return picker.input;
    }
    (chosen.length ? chosen : [undefined]).forEach(field => addRow(field));
    add.onclick = () => addRow().focus();
    return { values: () => rows.map(row => ({ work_field_id: row.picker.value, years: row.years.valueAsNumber })) };
}
