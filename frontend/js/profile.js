import { card, people, certificateBadge } from './people.js';
export function show(page) {
    const paid = sessionStorage.plan === 'paid';
    page.querySelector('#identity').innerHTML = card(people[0]);
    const [employee, employer, posts, certificates] = page.querySelectorAll('button');
    employer.disabled = !paid;
    function mode(hiring) {
        sessionStorage.mode = hiring && paid ? 'Employer' : 'Employee';
        employee.classList.toggle('secondary', sessionStorage.mode !== 'Employee');
        employer.classList.toggle('secondary', sessionStorage.mode !== 'Employer');
        page.querySelector('#plan').textContent = !paid ? 'Employer requires a paid account.' :
            hiring ? 'I want to find others.' : 'I want to be found.';
    }
    employee.onclick = () => mode(false);
    employer.onclick = () => mode(true);
    mode(sessionStorage.mode === 'Employer');
    const feed = page.querySelector('#feed');
    posts.onclick = () => {
        posts.className = '';
        certificates.className = 'secondary';
        feed.innerHTML = '<article><small>Lejla Hadžić · Sarajevo</small><h2>Available for supplier audits</h2>I have openings for on-site quality reviews on Mondays and Tuesdays.</article>';
    };
    certificates.onclick = () => {
        posts.className = 'secondary';
        certificates.className = '';
        feed.innerHTML = '<div class="grid">'+people[0][4].map(type =>
            '<article><svg viewBox="0 0 260 150" role="img" aria-label="Demo certificate illustration"><rect width="260" height="150" fill="#e2f3fa"/><rect x="42" y="16" width="176" height="118" fill="white"/><path stroke="#B2CBD3" stroke-width="4" d="M75 78h110M75 90h75M75 102h60"/><text x="130" y="58" text-anchor="middle" font-size="20">'+type+'</text><circle cx="183" cy="105" r="15" fill="#008DB9"/></svg><div class="row">'+certificateBadge(type)+'<span class="tag">✓ Valid</span></div><small>Lejla Hadžić · Demo</small></article>').join('')+'</div>';
    };
    posts.click();
}
