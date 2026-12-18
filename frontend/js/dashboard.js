import { people } from './people.js';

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
    const jobs = ['Site supervision', 'Security audit', 'Safety training'];
    const candidates = [
        { person: people[4], job: jobs[0], state: 'Awaiting review' },
        { person: people[2], job: jobs[1], state: 'Awaiting review' },
        { person: people[1], job: jobs[2], state: 'Hired' }
    ];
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

export async function show(page, preview) {
    const hiring = sessionStorage.plan === 'paid' && sessionStorage.mode === 'Employer';
    page.querySelector('#role').textContent = hiring ? 'Employer' : 'Employee';
    const render = hiring ? employerView : employeeView;
    render(page.querySelector('#metrics'), page.querySelector('#activity'));
    if (preview) return;
    const checks = page.querySelector('#checks');
    checks.hidden = false;
    const results = checks.querySelector('div');
    try {
        const { showChecks } = await import('./checks.js');
        await showChecks(results);
    } catch {
        results.textContent = 'Contractor checks unavailable.';
    }
}
