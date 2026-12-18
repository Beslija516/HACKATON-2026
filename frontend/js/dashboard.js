import { api } from './api.js';
import { evidence } from './evidence.js';

export async function show(page, review=false) {
    const labels = {ready:'Ready to start',blocked:'Blocked',needs_look:'Needs a look'};
    for (const person of await api('/contractors')) {
        if (review && person.status === 'ready') continue;
        const item = document.createElement('details');
        item.innerHTML = '<summary><img class="avatar small" alt=""><strong></strong> · <span></span></summary><p></p><ul></ul><div></div>';
        item.querySelector('strong').textContent = person.full_name;
        const photo = item.querySelector('img');
        photo.src = 'img/profiles/' + person.full_name.toLowerCase().replace(/ /g,'-') + '.png';
        photo.onerror = () => photo.remove();
        const badge = item.querySelector('span');
        badge.className = person.status;
        badge.textContent = labels[person.status];
        item.querySelector('p').textContent = [person.role || 'No role', person.start_date || 'No start date'].join(' · ');
        for (const reason of person.reasons) {
            const li = document.createElement('li');
            li.textContent = [reason.message,reason.certificate_type,reason.upload_id,reason.field].filter(Boolean).join(' · ');
            item.querySelector('ul').append(li);
        }
        const docs = item.querySelector('div');
        item.ontoggle = async () => {
            if (!item.open || docs.childElementCount) return;
            docs.textContent = 'Loading…';
            try {
                const result = await api('/contractors/' + encodeURIComponent(person.contractor_id));
                docs.replaceChildren(...result.documents.map(evidence));
                if (!result.documents.length) docs.textContent = 'No documents.';
            } catch {
                docs.textContent = 'Documents unavailable. Reopen to retry.';
            }
        };
        page.append(item);
    }
    if (!page.querySelector('details')) page.append('No cases.');
}
