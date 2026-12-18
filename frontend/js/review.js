import { api } from './api.js';
import { showChecks } from './checks.js';

export async function show(page, preview) {
    const queue = page.querySelector('#queue');
    const status = page.querySelector('[role=status]');
    const id = new URLSearchParams(location.hash.split('?')[1]).get('id');
    if (preview) {
        const local = await import('./preview-documents.js');
        status.textContent = 'Demo · Changes last until refresh';
        local.render(queue,id);
        return;
    }
    const user = await api('/profile');
    if (user.account_type !== 'company' || user.missing?.length) {
        status.textContent = user.account_type === 'company' ? 'Complete your profile first.' : 'Only employers can review documents.';
        queue.innerHTML = '<a href="#profile">Open my profile →</a>';
        return;
    }
    const contractor = new URLSearchParams(location.hash.split('?')[1]).get('contractor');
    await showChecks(queue,true,contractor,id);
    const count = queue.querySelectorAll('details').length;
    status.textContent = count ? count + (count === 1 ? ' contractor' : ' contractors') : 'No pending reviews.';
}
