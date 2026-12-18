import { api } from './api.js';
import { evidence } from './evidence.js';
import { reviewForm } from './review-form.js';

const labels = {ready:'Ready to start',blocked:'Blocked',needs_look:'Needs a look'};

export async function showChecks(page, review=false, contractor=null, upload=null) {
    const [people, types] = await Promise.all([api('/contractors'), api('/certificate-types')]);
    for (const person of people) {
        const selected = contractor !== null && String(person.contractor_id) === contractor;
        if (review && !selected && person.status === 'ready') continue;
        const item = document.createElement('details');
        item.innerHTML = '<summary><img class="avatar small" alt=""><strong></strong> · <span></span></summary><p></p><ul></ul><div></div>';
        item.querySelector('strong').textContent = person.full_name;
        const photo = item.querySelector('img');
        photo.onerror = () => photo.remove();
        photo.src = 'api/photos/' + person.full_name.toLowerCase().replaceAll(' ','-');
        item.querySelector('p').textContent = [person.role || 'No role', person.start_date || 'No start date'].join(' · ');
        const docs = item.querySelector('div');

        function showStatus(result) {
            const badge = item.querySelector('span');
            badge.className = result.status;
            badge.textContent = labels[result.status];
            item.querySelector('ul').replaceChildren(...result.reasons.map(reason => {
                const li = document.createElement('li');
                li.textContent = [reason.message,reason.certificate_type,reason.upload_id,reason.field?.replaceAll('_',' ')].filter(Boolean).join(' · ');
                return li;
            }));
        }
        function showDocuments(result) {
            const documents = [...result.documents].sort((a,b) => Number(String(b.upload_id) === upload) - Number(String(a.upload_id) === upload));
            docs.replaceChildren(...documents.map(doc => {
                const box = evidence(doc);
                if (review) {
                    box.querySelector('article').append(reviewForm(doc, types, updated => {
                        showStatus(updated);
                        showDocuments(updated);
                        item.querySelector('summary').scrollIntoView({block:'center'});
                    }));
                }
                return box;
            }));
            if (!result.documents.length) docs.textContent = 'No documents.';
        }
        showStatus(person);
        item.ontoggle = async () => {
            if (!item.open || docs.childElementCount) return;
            docs.textContent = 'Loading…';
            try {
                showDocuments(await api('/contractors/' + encodeURIComponent(person.contractor_id)));
            } catch {
                docs.textContent = 'Documents unavailable. Reopen to retry.';
            }
        };
        if (selected) page.prepend(item);
        else page.append(item);
        item.open = selected || (review && !contractor && page.childElementCount === 1);
    }
    if (!review && !page.querySelector('details')) page.append('No cases.');
}
