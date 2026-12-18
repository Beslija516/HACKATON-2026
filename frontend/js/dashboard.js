import { jobs, candidates } from './demo-hiring.js';
import { people } from './people.js';
import { api } from './api.js';

const demoApplications = [
    { job: 'Supplier audit', city: 'Sarajevo', status: 'Accepted' },
    { job: 'Quality inspection', city: 'Mostar', status: 'Pending' },
    { job: 'Process review', city: 'Tuzla', status: 'Declined' }
];

function metric(container, label, value) {
    const card = document.createElement('article');
    const heading = document.createElement('h2');
    heading.textContent = label;
    const number = document.createElement('strong');
    number.textContent = value;
    card.append(heading, number);
    container.append(card);
}

function list(container, title, rows, empty) {
    const panel = document.createElement('article');
    const heading = document.createElement('h2');
    heading.textContent = title;
    panel.append(heading);
    for (const [name, detail] of rows) {
        const row = document.createElement('div');
        row.className = 'row';
        const label = document.createElement('strong');
        label.textContent = name;
        const note = document.createElement('small');
        note.textContent = detail;
        row.append(label, note);
        panel.append(row);
    }
    if (!rows.length) panel.append(empty);
    container.append(panel);
}

function employerView(metrics, panels) {

    const waiting = candidates.filter(c => c.state === 'Awaiting review');
    const hires = candidates.filter(c => c.state === 'Hired');
    metric(metrics, 'Active listings', jobs.length);
    metric(metrics, 'Applicants', candidates.length);
    metric(metrics, 'Awaiting review', waiting.length);
    list(panels, 'Recent hires', hires.map(c => [c.person[0], c.job]), 'No hires yet.');
    list(panels, 'Candidates awaiting review', waiting.map(c => [c.person[0], c.job]), 'No pending reviews.');
    list(panels, 'Recent activity', candidates.map(c =>
        [c.person[0], c.state === 'Hired' ? 'Hired for ' + c.job : 'Applied for ' + c.job]));
}

function employeeView(metrics, panels) {
    const accepted = demoApplications.filter(a => a.status === 'Accepted');
    metric(metrics, 'Applications sent', demoApplications.length);
    metric(metrics, 'Accepted', accepted.length);
    metric(metrics, 'Declined', demoApplications.filter(a => a.status === 'Declined').length);
    list(panels, 'Upcoming jobs', accepted.map(a => [a.job, a.city]), 'No upcoming jobs.');
    list(panels, 'Expiring soon', [], 'Expiry dates unavailable.');
    list(panels, 'Verification status', [[people[0][0], people[0][6] ? '✓ Verified' : 'Pending review']]);
}

async function companyView(user, metrics, panels) {
    const jobs = await api('/jobs?user_id=' + user.user_id);
    const applicants = (await Promise.all(jobs.map(async job =>
        (await api('/jobs/' + job.job_id + '/applications')).map(item => [item.profile.name, job.title])))).flat();
    metric(metrics, 'Active listings', jobs.length);
    metric(metrics, 'Applicants', applicants.length);
    list(panels, 'Your listings', jobs.map(job => [job.title, job.start_date]), 'No listings yet.');
    list(panels, 'Applicants', applicants, 'No applicants yet.');
}

async function workerView(user, metrics, panels) {
    const jobs = user.missing.length ? [] : await api('/jobs');
    const applied = jobs.filter(job => job.applied);
    metric(metrics, 'Open jobs', jobs.length);
    metric(metrics, 'Applications sent', applied.length);
    metric(metrics, 'Certificates', user.certificates.length);
    list(panels, 'Jobs you applied for', applied.map(job => [job.title, job.company + ' · ' + job.start_date]), 'No applications yet.');
    list(panels, 'Your certificates', user.certificates.map(item => [item.title, item.checked ? 'Checked' : 'Not checked yet']), 'No certificates yet.');
}

export async function show(page, preview) {
    const metrics = page.querySelector('#metrics');
    const panels = page.querySelector('#activity');
    const role = page.querySelector('#role');
    if (preview) {
        const hiring = sessionStorage.plan === 'paid' && sessionStorage.mode === 'Employer';
        role.textContent = (hiring ? 'Employer' : 'Employee') + ' · Demo';
        (hiring ? employerView : employeeView)(metrics, panels);
        return;
    }
    const user = await api('/profile');
    const company = user.account_type === 'company';
    role.textContent = user.name;
    await (company ? companyView : workerView)(user, metrics, panels);
    if (!company) return;
    const checks = page.querySelector('#checks');
    checks.hidden = false;
    const { showChecks } = await import('./checks.js');
    await showChecks(checks.querySelector('div'));
}
