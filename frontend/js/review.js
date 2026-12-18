import { api } from './api.js';
import { send } from './login.js';
import { evidence } from './evidence.js';
import { reviewForm } from './review-form.js';

export async function show(page, preview) {
    const signIn = page.querySelector('#staff');
    const panel = page.querySelector('#admin');
    const queue = page.querySelector('#queue');
    const message = panel.querySelector('[role=status]');
    const access = signIn.querySelector('[role=status]');
    const form = signIn.querySelector('form');
    const logout = panel.querySelector('button');
    const count = panel.querySelector('#pending');
    const undo = panel.querySelector('#undo');

    function locked() {
        sessionStorage.removeItem('staffSession');
        panel.hidden = true;
        queue.replaceChildren();
        signIn.hidden = false;
        form.reset();
        if (preview) {
            form.querySelectorAll('label').forEach(label => {
                label.hidden = true;
                label.querySelector('input').disabled = true;
            });
            form.querySelector('button').textContent = 'Open staff demo';
        }
    }

    async function load() {
        try {
            if (preview) {
                if (!sessionStorage.staffDemo) return locked();
                const local = await import('./preview-documents.js');
                local.render(queue);
                count.textContent = 'Demo';
                message.textContent = 'Local drafts only';
            } else {
                const [cases,types] = await Promise.all([api('/reviews'),api('/certificate-types')]);
                count.textContent = cases.length + ' pending';
                message.textContent = cases.length ? '' : 'All caught up. No certificates need review.';
                queue.replaceChildren();
                for (const [index,entry] of cases.entries()) {
                    const {document:doc,full_name,reasons} = entry;
                    const item = document.createElement('details');
                    item.innerHTML = '<summary><strong></strong> · <span class="needs_look"></span></summary><ul></ul>';
                    item.querySelector('strong').textContent = full_name + ' · ' + doc.declared_type + ' · ' + doc.upload_id;
                    item.querySelector('span').textContent = reasons.map(r => r.field?.replaceAll('_',' ') || 'Unread scan').join(', ');
                    for (const reason of reasons) {
                        const li = document.createElement('li');
                        li.textContent = reason.message;
                        item.querySelector('ul').append(li);
                    }
                    const url = 'api/reviews/' + encodeURIComponent(doc.upload_id) + '/image';
                    const box = evidence(doc,url);
                    box.querySelector('article').append(reviewForm(doc,types,async updated => {
                        await load();
                        // The person's new status, so you can see what the review changed.
                        const status = {ready:'Ready to start',blocked:'Blocked',needs_look:'Needs a look'}[updated.status];
                        if (status) message.textContent = full_name + ' is now: ' + status;
                        message.scrollIntoView({block:'center'});
                        undo.hidden = false;
                        undo.textContent = 'Undo review · ' + doc.upload_id;
                        undo.onclick = async () => {
                            undo.disabled = true;
                            try {
                                await api('/uploads/' + encodeURIComponent(doc.upload_id) + '/review',{method:'DELETE'});
                                undo.hidden = true;
                                await load();
                            } catch {
                                message.textContent = 'Could not undo review.';
                            } finally {
                                undo.disabled = false;
                            }
                        };
                    },null,reasons));
                    item.append(box);
                    item.open = index === 0;
                    queue.append(item);
                }
            }
            signIn.hidden = true;
            panel.hidden = false;
            if (!preview && !sessionStorage.staffSession) {
                logout.hidden = true;
                panel.querySelector('small').textContent = 'CONTRACTOR DOCUMENTS';
            }
        } catch (error) {
            if (error.status === 403 || error.status === 401) return locked();
            throw error;
        }
    }

    form.onsubmit = async event => {
        event.preventDefault();
        const button = form.querySelector('button');
        button.disabled = true;
        try {
            if (preview) sessionStorage.staffDemo = 'yes';
            else {
                await send('/staff/login',Object.fromEntries(new FormData(form)));
                sessionStorage.removeItem('signedIn');
                sessionStorage.staffSession = 'yes';
            }
            form.reset();
            access.textContent = '';
            await load();
        } catch (error) {
            access.textContent = error.status === 401 ? 'Invalid staff credentials.' : 'Could not open review queue.';
        } finally {
            button.disabled = false;
        }
    };
    logout.onclick = async () => {
        try {
            if (!preview) await api('/logout',{method:'POST'});
            sessionStorage.removeItem('staffDemo');
            undo.hidden = true;
            locked();
        } catch {
            message.textContent = 'Sign-out failed. Try again.';
        }
    };
    await load(); // opens for staff and for companies, otherwise it shows the staff sign-in
}
