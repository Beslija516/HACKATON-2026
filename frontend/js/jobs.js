import { api as serverApi } from './api.js';
import { send as serverSend } from './login.js';
import { fieldPicker as serverPicker } from './field-picker.js';

const modes = { remote: 'Remote', on_site: 'On site', both: 'Remote or on site' };
const per = { hour: 'per hour', day: 'per day', month: 'per month', job: 'for the whole job' };
const checkWords = { missing: 'missing', not_checked: 'not checked yet', checked: 'checked' };

function make(tag, text, className) {
    const element = document.createElement(tag);
    if (text) element.textContent = text;
    if (className) element.className = className;
    return element;
}
function tags(texts, className) {
    const box = make('div', '', 'tags');
    box.append(...texts.filter(Boolean).map(text => make('span', text, className)));
    return box;
}
// What the person has for each required certificate. Never shown as fine unless it was checked.
function certificates(list) {
    const box = make('div', '', 'tags');
    for (const item of list) {
        box.append(make('span', item.certificate + ' · ' + checkWords[item.status],
            { missing: 'blocked', not_checked: 'needs_look', checked: 'ready' }[item.status]));
    }
    return box;
}

export async function show(page, preview) {
    const local = preview ? await import('./preview-jobs.js') : null;
    const api = local?.request ?? serverApi;
    const send = local?.submit ?? serverSend;
    const fieldPicker = local?.picker ?? serverPicker;
    if (preview) page.querySelector('h1').append(make('span','Demo','tag'));
    const [user, types, options] = await Promise.all([api('/profile'), api('/certificate-types'), api('/profile-options')]);
    const company = user.account_type === 'company';
    const filters = page.querySelector('#filters');
    const list = page.querySelector('#jobs');
    const count = page.querySelector('#count');
    const filterField = fieldPicker();
    filterField.input.required = false;
    filterField.input.placeholder = 'Any';
    page.querySelector('#filter-field').append(filterField.element);
    let loadNumber = 0;
    let loadedQuery = '';

    function currentQuery() {
        const query = new URLSearchParams(new FormData(filters));
        if (filterField.value) query.set('work_field_id', filterField.value);
        return query.toString();
    }
    async function load() {
        const number = ++loadNumber;
        loadedQuery = currentQuery();
        const jobs = await api('/jobs?' + loadedQuery);
        if (number !== loadNumber) return;
        count.textContent = jobs.length + (jobs.length === 1 ? ' job' : ' jobs');
        list.replaceChildren(...jobs.map(card));
        if (!jobs.length) list.textContent = 'No jobs found.';
    }
    let timer;
    filters.oninput = filters.onchange = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (currentQuery() === loadedQuery) return; // leaving a filter without changing it keeps the open job open
            load().catch(error => {
                count.textContent = '';
                list.textContent = error.message;
            });
        }, 250);
    };
    filters.onsubmit = event => event.preventDefault();

    function card(job) {
        const own = job.user_id === user.user_id;
        const item = make('details');
        const summary = make('summary');
        summary.append(make('strong', job.title), ' · ' + job.company + ' ');
        if (job.applied) summary.append(make('span', 'Applied', 'ready'));
        if (own) summary.append(make('span', 'Your job', 'tag blue'));
        const facts = tags([
            job.work_field,
            [job.city, modes[job.work_mode]].filter(Boolean).join(' · '),
            job.start_date ? job.start_date + ' to ' + job.end_date : 'Dates not stated',
            job.working_hours,
            job.salary === null ? 'Pay not stated' : job.salary + ' KM ' + per[job.salary_per],
            job.people_needed + (job.people_needed === 1 ? ' person needed' : ' people needed')
        ], 'tag blue');
        const more = make('div');
        item.append(summary, facts, make('p', job.description, 'text'), more);
        item.ontoggle = async () => {
            if (!item.open || more.childElementCount) return;
            more.textContent = 'Loading…';
            try {
                more.replaceChildren(...(own ? await ownJob(job, item) : await apply(job)));
            } catch (error) {
                more.textContent = error.message;
            }
        };
        return item;
    }

    async function apply(job) {
        const details = await api('/jobs/' + job.job_id);
        const parts = [];
        if (details.certificate_check.length) {
            parts.push(make('h3', company ? 'Required certificates' : 'Required certificates and yours'),
                company ? tags(job.required_certificates, 'tag blue') : certificates(details.certificate_check));
        }
        if (company) return parts.length ? parts : [make('p', 'No certificates required.')];
        const form = make('form');
        const status = make('p');
        status.setAttribute('role', 'status');
        const button = make('button', details.applied ? 'Withdraw application' : 'Apply');
        if (details.applied) button.className = 'secondary';
        else {
            const label = make('label', 'Message to the company, optional');
            const message = make('textarea');
            message.name = 'message';
            message.maxLength = 500;
            message.rows = 3;
            label.append(message);
            form.append(label);
            if (details.certificate_check.some(item => item.status === 'missing')) {
                form.append(make('p', 'You can still apply, but the company will see that a certificate is missing.', 'muted'));
            }
        }
        form.append(button, status);
        form.onsubmit = async event => {
            event.preventDefault();
            button.disabled = true;
            const url = '/jobs/' + job.job_id + '/apply';
            try {
                if (details.applied) await api(url, { method: 'DELETE' });
                else await send(url, { message: form.elements.message.value });
                await load();
                count.textContent = preview ? (details.applied ? 'Demo application withdrawn.' : 'Demo application saved.') : details.applied ? 'Application withdrawn.' : 'Application sent to ' + job.company + '.';
                count.scrollIntoView({ block: 'center' });
            } catch (error) {
                status.textContent = error.message;
                button.disabled = false;
            }
        };
        return [...parts, form];
    }

    async function ownJob(job, item) {
        const applications = await api('/jobs/' + job.job_id + '/applications');
        const parts = [];
        if (job.required_certificates.length) parts.push(make('h3', 'Required certificates'), tags(job.required_certificates, 'tag blue'));
        parts.push(make('h3', 'Applicants (' + applications.length + ')'));
        if (!applications.length) parts.push(make('p', 'Nobody has applied yet.'));
        for (const { profile, message, certificate_check } of applications) {
            const person = make('article');
            const head = make('div', '', 'row');
            const name = make('strong', profile.name);
            if (profile.photo_url) {
                const photo = make('img', '', 'avatar small');
                photo.src = profile.photo_url;
                photo.alt = '';
                name.prepend(photo);
            }
            head.append(name, make('small', [profile.city, modes[profile.work_mode]].filter(Boolean).join(' · ')));
            person.append(head, tags(profile.work_fields.map(field => field.name + ' · ' + field.years + (field.years === 1 ? ' year' : ' years')), 'tag blue'));
            if (message) person.append(make('p', message, 'text'));
            person.append(certificates(certificate_check));
            parts.push(person);
        }
        const remove = make('button', 'Remove job', 'secondary');
        remove.onclick = async () => {
            if (remove.textContent === 'Remove job') {
                remove.textContent = 'Remove it and its applications?';
                return;
            }
            try {
                await api('/jobs/' + job.job_id, { method: 'DELETE' });
                item.remove();
                await load();
            } catch (error) {
                remove.textContent = error.message;
            }
        };
        parts.push(remove);
        return parts;
    }

    if (company) {
        const post = page.querySelector('#post');
        const form = post.querySelector('form');
        const status = form.querySelector('[role=status]');
        const button = form.querySelector('button:not([type])');
        const holder = page.querySelector('#post-field');
        let picker = fieldPicker();
        holder.append(picker.element);
        post.hidden = false;
        const names = new Set([...Object.keys(types), ...options.certificate_standards.map(item => item.name)]);
        for (const name of [...names].sort()) {
            const label = make('label', '', 'check');
            const box = make('input');
            box.type = 'checkbox';
            box.value = name;
            label.append(box, name);
            page.querySelector('#required').append(label);
        }
        const modeChanged = () => form.elements.city.required = form.elements.work_mode.value !== 'remote';
        form.elements.work_mode.onchange = modeChanged;
        form.onsubmit = async event => {
            event.preventDefault();
            button.disabled = true;
            status.textContent = 'Posting…';
            const data = Object.fromEntries(new FormData(form));
            data.work_field_id = picker.value;
            data.required_certificates = [...page.querySelectorAll('#required :checked')].map(box => box.value);
            try {
                await send('/jobs', data);
                form.reset();
                modeChanged();
                picker.element.remove();
                picker = fieldPicker();
                holder.append(picker.element);
                status.textContent = preview ? 'Demo job saved.' : 'Job posted.';
                await load();
            } catch (error) {
                status.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        };
    }
    await load();
}
