import { api } from './api.js';
import { evidence } from './evidence.js';
export async function show(page) {
    const form = page.querySelector('form');
    const button = form.querySelector('button');
    const message = page.querySelector('[role=status]');
    const result = page.querySelector('#result');
    const [people,types] = await Promise.all([api('/contractors'),api('/certificate-types')]);
    for (const p of people) form.elements.contractor_id.add(new Option(p.full_name,p.contractor_id));
    for (const type of Object.keys(types)) form.elements.declared_type.add(new Option(type,type));
    button.disabled = false;
    form.onsubmit = async event => {
        event.preventDefault();
        button.disabled = true;
        message.textContent = 'Reading certificate…';
        result.replaceChildren();
        try {
            const doc = await api('/uploads',{method:'POST',body:new FormData(form)});
            message.textContent = 'Uploaded. Check the evidence below.';
            result.append(evidence(doc));
            form.reset();
        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    };
}
