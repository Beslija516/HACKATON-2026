import { api } from './api.js';
import { send } from './login.js';
import { fieldPicker, fieldRows } from './field-picker.js';

const words = {
    available:'Available', open_to_offers:'Open to offers', unavailable:'Unavailable',
    remote:'Remote', on_site:'On site', both:'Remote or on site',
    contractor:'Employee', company:'Employer', vendor:'Vendor', volunteer:'Volunteer'
};

// The signed-in person's own profile, with everything they can change.
export async function account(page) {
    const [user, options] = await Promise.all([api('/profile'), api('/profile-options')]);
    page.innerHTML = `<div class="split">
<article id="me"><div class="row"><span class="photo"></span><span class="tag" id="status"></span></div>
<h1></h1><p class="muted" id="about"></p><p id="bio"></p><ul id="work"></ul><div class="tags" id="badges"></div>
<div class="tags"><label class="action secondary">Change photo<input type="file" id="photo" accept="image/png,image/jpeg,image/webp" hidden></label>
<button class="secondary" id="remove-photo">Remove photo</button><button id="out">Sign out</button></div><p role="status"></p></article>
<div>
<details><summary>Edit profile</summary><form id="edit">
<label>Name<input name="name" required maxlength="100"></label>
<label>Bio<textarea name="bio" rows="4" maxlength="500"></textarea></label>
<label>City<input name="city" required maxlength="100"></label>
<label>Work status<select name="work_status"></select></label>
<label>Location<select name="work_mode"><option value="">Not set</option></select></label>
<button>Save profile</button><p role="status"></p></form></details>
<details><summary>Fields of work</summary><form id="fields"><div></div>
<div class="tags"><button type="button" class="secondary">+ Add field</button><button type="submit">Save fields</button></div><p role="status"></p></form></details>
<details open><summary>Certificates</summary><div id="certificates"></div><form id="add"><h3>Add a certificate</h3>
<label>Title<input name="title" required maxlength="150"></label>
<label id="field">Field of work</label>
<label>Gives the badge<select name="standard_id"><option value="">No badge</option></select></label>
<label>Image<input type="file" name="image" required accept="image/png,image/jpeg,image/webp"></label>
<label class="check"><input name="allow_review" type="checkbox" value="yes" required>Allow AI reading and CertTrack staff review if unclear.</label>
<button>Add certificate</button><p role="status"></p></form></details>
<details><summary>Badges to show</summary><form id="choose"><div></div><button>Save badges</button><p role="status"></p></form></details>
</div></div>`;
    const $ = selector => page.querySelector(selector);
    const edit = $('#edit').elements;
    for (const value of options.work_statuses) edit.work_status.add(new Option(words[value], value));
    for (const value of options.work_modes) edit.work_mode.add(new Option(words[value], value));
    for (const standard of options.certificate_standards) $('#add').elements.standard_id.add(new Option(standard.name, standard.standard_id));
    for (const key of ['name','bio','city','work_status','work_mode']) edit[key].value = user[key] ?? '';
    const rows = fieldRows($('#fields div'), $('#fields button[type=button]'), user.work_fields);
    let picker = fieldPicker();
    $('#field').append(picker.element);
    render(user);

    function badge(item) {
        const span = document.createElement('span');
        span.className = 'tag' + (item.verified ? '' : ' blue');
        // Never show a certificate that nobody has checked as if it were confirmed.
        span.textContent = item.label + (item.kind === 'certificate' && !item.verified ? ' · not checked yet' : '');
        return span;
    }
    function render(profile) {
        const photo = document.createElement(profile.photo_url ? 'img' : 'span');
        photo.className = 'avatar';
        if (profile.photo_url) { photo.src = profile.photo_url; photo.alt = 'Your photo'; }
        else photo.textContent = profile.name.split(' ').slice(0,2).map(part => part[0]).join('');
        $('.photo').replaceChildren(photo);
        $('#remove-photo').hidden = !profile.photo_url;
        $('#status').textContent = words[profile.work_status];
        $('h1').textContent = profile.name;
        $('#about').textContent = [words[profile.account_type], profile.email, profile.city, words[profile.work_mode]].filter(Boolean).join(' · ');
        $('#bio').textContent = profile.bio ?? '';
        $('#work').replaceChildren(...profile.work_fields.map(field => {
            const li = document.createElement('li');
            li.textContent = field.name + ' · ' + field.years + (field.years === 1 ? ' year' : ' years');
            return li;
        }));
        $('#badges').replaceChildren(...profile.badges.map(badge));

        $('#certificates').replaceChildren(...profile.certificates.map(certificate => {
            const row = document.createElement('div');
            row.className = 'row';
            row.innerHTML = '<a target="_blank" rel="noopener"><img class="thumb" alt=""><span></span></a><small></small><span class="tags"><button type="button" class="secondary"></button><button type="button" class="secondary"></button><button type="button" class="secondary">Remove</button></span>';
            const url = '/profile/certificates/' + certificate.certificate_id;
            row.querySelector('a').href = row.querySelector('img').src = certificate.image_url;
            row.querySelector('a span').textContent = certificate.title;
            row.querySelector('small').textContent = [certificate.work_field, certificate.checked ? 'Checked' : certificate.pending_review ? 'Staff review pending' : 'Not verified', certificate.hidden ? 'Hidden' : certificate.shared ? 'Others can see the image' : 'Not shared publicly'].filter(Boolean).join(' · ');
            const [share, hide, remove] = row.querySelectorAll('button');
            share.textContent = certificate.shared ? 'Stop sharing image' : 'Share image';
            share.hidden = certificate.hidden;
            share.onclick = () => save($('#add'), () => send(url, { shared: !certificate.shared }, 'PATCH'));
            hide.textContent = certificate.hidden ? 'Show' : 'Hide';
            hide.onclick = () => save($('#add'), () => send(url, { hidden: !certificate.hidden }, 'PATCH'));
            remove.onclick = () => {
                if (remove.textContent === 'Remove') remove.textContent = 'Remove for good?';
                else save($('#add'), () => api(url, { method: 'DELETE' }));
            };
            return row;
        }));
        if (!profile.certificates.length) $('#certificates').textContent = 'No certificates yet.';

        const shown = profile.badges.map(item => item.badge);
        $('#choose div').replaceChildren(...profile.available_badges.map(item => {
            const label = document.createElement('label');
            label.className = 'check';
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.value = item.badge;
            box.checked = shown.includes(item.badge);
            label.append(box, badge(item));
            return label;
        }));
    }
    async function save(place, action) {
        const status = place.querySelector('[role=status]');
        status.textContent = 'Saving…';
        try {
            render(await action());
            status.textContent = 'Saved.';
            return true;
        } catch (error) {
            status.textContent = error.message;
            return false;
        }
    }
    $('#edit').onsubmit = event => {
        event.preventDefault();
        save(event.target, () => send('/profile', Object.fromEntries(new FormData(event.target)), 'PATCH'));
    };
    $('#fields').onsubmit = event => {
        event.preventDefault();
        save(event.target, () => send('/profile/work-fields', { work_fields: rows.values() }, 'PUT'));
    };
    $('#choose').onsubmit = event => {
        event.preventDefault();
        const badges = [...event.target.querySelectorAll(':checked')].map(box => box.value);
        save(event.target, () => send('/profile/badges', { badges }, 'PUT'));
    };
    $('#add').onsubmit = async event => {
        event.preventDefault();
        const form = event.target;
        const data = new FormData(form);
        data.append('work_field_id', picker.value);
        const submit = form.querySelector('button:not([type])');
        submit.disabled = true;
        const added = await save(form, () => api('/profile/certificates', { method: 'POST', body: data }));
        submit.disabled = false;
        if (added) {
            form.reset();
            picker.element.remove();
            picker = fieldPicker();
            $('#field').append(picker.element);
        }
    };
    $('#photo').onchange = async event => {
        const data = new FormData();
        data.append('image', event.target.files[0]);
        await save($('#me'), () => api('/profile/photo', { method: 'POST', body: data }));
        event.target.value = '';
    };
    $('#remove-photo').onclick = () => save($('#me'), () => api('/profile/photo', { method: 'DELETE' }));
    $('#out').onclick = async () => {
        try {
            await api('/logout', { method: 'POST' });
            sessionStorage.removeItem('signedIn');
            location.hash = 'login';
        } catch {
            $('#me [role=status]').textContent = 'Could not sign out. Try again.';
        }
    };
}
