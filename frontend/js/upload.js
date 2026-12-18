import { api } from './api.js';
import { evidence } from './evidence.js';

export async function show(page, preview) {
    const form = page.querySelector('form');
    const button = form.querySelector('button');
    const message = page.querySelector('[role=status]');
    const result = page.querySelector('#result');
    const image = page.querySelector('#upload-area img');
    const input = form.elements.image;
    const local = preview ? await import('./preview-documents.js') : null;
    const user = preview ? null : await api('/profile');
    const personal = user && user.account_type !== 'company';
    if (personal) {
        const link = page.querySelector('a');
        link.href = '#profile';
        link.textContent = 'My profile →';
        form.elements.contractor_id.parentElement.innerHTML = 'Title<input name="title" maxlength="150" required>';
        form.elements.declared_type.parentElement.innerHTML = 'Field of work<select required name="work_field_id"><option value="">Choose a field</option></select>';
        for (const field of await api('/work-fields')) {
            form.elements.work_field_id.add(new Option(field.name,field.work_field_id));
        }
        button.textContent = 'Add to profile';
    } else {
        if (user?.missing?.length) {
            message.textContent = 'Complete your profile first.';
            const link = document.createElement('a');
            link.href = '#profile';
            link.textContent = 'Edit profile →';
            form.replaceWith(link);
            return;
        }
        const [people,types] = local ? [local.contractors,local.types] :
            await Promise.all([api('/contractors'),api('/certificate-types')]);
        for (const p of people) form.elements.contractor_id.add(new Option(p.full_name,p.contractor_id));
        for (const type of Object.keys(types)) form.elements.declared_type.add(new Option(type,type));
        if (!people.length || !Object.keys(types).length) {
            message.textContent = 'No contractors or certificate types available.';
            return;
        }
        if (local) {
            button.textContent = 'Add to review';
            message.textContent = 'Demo · Local preview only';
        }
    }
    button.disabled = false;
    input.onchange = () => {
        image.hidden = true;
        result.replaceChildren();
        const file = input.files[0];
        input.setCustomValidity('');
        if (!file) return;
        if (!['image/png','image/jpeg','image/webp'].includes(file.type)) {
            input.setCustomValidity('Choose a PNG, JPG or WebP image.');
            input.reportValidity();
            return;
        }
        const url = URL.createObjectURL(file);
        image.onload = () => { URL.revokeObjectURL(url); image.hidden = false; };
        image.onerror = () => {
            URL.revokeObjectURL(url);
            input.setCustomValidity('Cannot open this image.');
            input.reportValidity();
        };
        image.src = url;
    };
    form.onsubmit = async event => {
        event.preventDefault();
        const data = new FormData(form);
        button.disabled = true;
        message.textContent = local || personal ? 'Adding…' : 'Reading certificate…';
        result.replaceChildren();
        try {
            if (personal) {
                await api('/profile/certificates',{method:'POST',body:data});
                message.textContent = 'Certificate added to your profile.';
                form.reset();
                image.hidden = true;
                return;
            }
            const doc = local ? local.add(data) : await api('/uploads',{method:'POST',body:data});
            message.textContent = local ? 'Added to demo review.' :
                doc.reading ? 'Uploaded. Check the evidence below.' : 'Uploaded. Manual review required.';
            const link = document.createElement('a');
            link.className = 'action';
            link.href = '#review?id=' + encodeURIComponent(doc.upload_id) + '&contractor=' + encodeURIComponent(doc.contractor_id);
            link.textContent = 'Open in review →';
            result.append(link,evidence(doc,local?.imageFor(doc)));
            form.reset();
            image.hidden = true;
        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    };
}
