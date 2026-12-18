import { api } from './api.js';

export async function show(page) {
    const message = page.querySelector('#message');
    try {
        const contractors = await api('/contractors');
        message.textContent = contractors.length ? '' : 'No contractors yet.';
        for (const contractor of contractors) {
            const row = page.querySelector('tbody').insertRow();
            for (const field of ['full_name', 'role', 'start_date']) {
                row.insertCell().textContent = contractor[field] ?? 'Missing';
            }
        }
    } catch (error) {
        message.textContent = error.message;
    }
}
