import { api } from './api.js';

// A searchable menu of the fixed fields of work. People can only pick, not type their own.
// Put picker.element in a label. picker.value is the chosen work_field_id, or ''.
export function fieldPicker(chosen) {
    const element = document.createElement('span');
    element.className = 'picker';
    element.innerHTML = '<input role="combobox" aria-expanded="false" autocomplete="off" placeholder="Search, for example tech" required><span class="options" role="listbox" hidden></span>';
    const input = element.querySelector('input');
    const list = element.querySelector('.options');
    const picker = { element, input, value: '' };
    let searchNumber = 0;

    function choose(field) {
        picker.value = field.work_field_id;
        input.value = field.name;
        input.setCustomValidity('');
        close();
        element.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function close() {
        searchNumber++;
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }
    async function search(text) {
        const number = ++searchNumber;
        const fields = await api('/work-fields?search=' + encodeURIComponent(text)).catch(() => []);
        if (number !== searchNumber) return;
        list.replaceChildren(...fields.map(field => {
            const option = document.createElement('button');
            option.type = 'button';
            option.setAttribute('role', 'option');
            option.textContent = field.name;
            option.onclick = () => { choose(field); input.focus(); close(); };
            return option;
        }));
        if (!fields.length) list.textContent = 'No field found. Try another word.';
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }
    input.oninput = () => {
        picker.value = '';
        input.setCustomValidity('Choose a field from the list.');
        search(input.value);
    };
    input.onclick = () => search(picker.value ? '' : input.value);
    element.onkeydown = event => {
        const options = [...list.querySelectorAll('button')];
        const at = options.indexOf(document.activeElement);
        if (event.key === 'Escape') close();
        else if (event.key === 'Enter' && document.activeElement === input && !list.hidden && options.length) options[0].click();
        else if (event.key === 'ArrowDown' && options.length) (options[at + 1] || options[0]).focus();
        else if (event.key === 'ArrowUp' && at >= 0) (options[at - 1] || input).focus();
        else return;
        event.preventDefault();
    };
    element.addEventListener('focusout', event => {
        if (!element.contains(event.relatedTarget)) close();
    });
    if (chosen) choose(chosen);
    return picker;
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
