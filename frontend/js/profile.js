import { api } from './api.js';
import { card, people, certificateBadge } from './people.js';
export function show(page, preview) {
    const id = new URLSearchParams(location.hash.split('?')[1]).get('id');
    if (!preview && id === null && sessionStorage.signedIn === 'yes') return account(page);
    const person = people[id ?? 0];
    if (!Array.isArray(person)) {
        page.textContent = 'Profile unavailable.';
        return;
    }
    window.scrollTo(0,0);
    if (id !== null) {
        page.querySelector('small').innerHTML = '<a href="#home">← Discover</a> / DEMO PROFILE';
        page.querySelector('#account').remove();
        const contact = page.querySelector('#contact');
        contact.hidden = false;
        const first = person[0].split(' ')[0];
        contact.querySelector('#address').textContent = first.toLowerCase() + '@example.com · ' + person[2];
        const form = contact.querySelector('form');
        const message = form.querySelector('textarea');
        const key = 'demo-message-' + id;
        message.value = sessionStorage.getItem(key) || '';
        const status = form.querySelector('[role=status]');
        message.oninput = () => status.textContent = '';
        form.onsubmit = event => {
            event.preventDefault();
            if (!message.value.trim()) {
                status.textContent = 'Write a message first.';
                return;
            }
            sessionStorage.setItem(key,message.value.trim());
            status.textContent = 'Draft saved for ' + first + '.';
        };
    } else {
        page.querySelector('#contact').remove();
        accountMode(page);
    }
    page.querySelector('#identity').innerHTML = card(person);
    const [posts, certificates] = page.querySelectorAll('#tabs button');
    renderTabs();

    function accountMode(page) {
        const paid = sessionStorage.plan === 'paid';

        const [employee, employer] = page.querySelectorAll('#account button');
        employer.disabled = !paid;
        function mode(hiring) {
            sessionStorage.mode = hiring && paid ? 'Employer' : 'Employee';
            employee.setAttribute('aria-pressed', String(!hiring)); employer.setAttribute('aria-pressed', String(hiring)); employee.classList.toggle('secondary', sessionStorage.mode !== 'Employee');
            employer.classList.toggle('secondary', sessionStorage.mode !== 'Employer');
            page.querySelector('#plan').textContent = !paid ? 'Employer requires a paid account.' :
                '';
        }
        employee.onclick = () => mode(false);
        employer.onclick = () => mode(true);
        mode(sessionStorage.mode === 'Employer');
    }
    function renderTabs() {
        const feed = page.querySelector('#feed');
        posts.onclick = () => {
            posts.setAttribute('aria-pressed','true'); certificates.setAttribute('aria-pressed','false'); posts.className = '';
            certificates.className = 'secondary';
            feed.innerHTML = person !== people[0] ? '<article>No posts yet.</article>' : '<article><small>Lejla Hadžić · Sarajevo</small><h2>Available for supplier audits</h2>I have openings for on-site quality reviews on Mondays and Tuesdays.</article>';
        };
        certificates.onclick = () => {
            posts.className = 'secondary';
            posts.setAttribute('aria-pressed','false'); certificates.setAttribute('aria-pressed','true'); certificates.className = '';
            feed.innerHTML = '<div class="grid">'+person[4].map(type =>
                '<article><svg viewBox="0 0 260 150" role="img" aria-label="Demo certificate illustration"><rect width="260" height="150" fill="#e2f3ee"/><rect x="42" y="16" width="176" height="118" fill="white"/><path stroke="#82aba3" stroke-width="4" d="M75 78h110M75 90h75M75 102h60"/><text x="130" y="58" text-anchor="middle" font-size="20">'+type+'</text><circle cx="183" cy="105" r="15" fill="#006b60"/></svg><div class="row">'+certificateBadge(type)+(person[6] ? '<span class="tag">✓ Valid</span>' : '<small>Pending review</small>')+'</div><small>'+person[0]+' · Demo</small></article>').join('')+'</div>';
        };
        posts.click();
    }
}

async function account(page) {
    const user = await api('/profile');
    page.innerHTML = '<article class="narrow"><small>MY PROFILE</small><h1></h1><p></p><ul></ul><button>Sign out</button><p role="status"></p></article>';
    page.querySelector('h1').textContent = user.name;
    page.querySelector('p').textContent = [user.email,user.city].filter(Boolean).join(' · ');
    for (const field of user.work_fields) {
        const item = document.createElement('li');
        item.textContent = field.name + ' · ' + field.years + ' years';
        page.querySelector('ul').append(item);
    }
    page.querySelector('button').onclick = async () => {
        try {
            await api('/logout',{method:'POST'});
            sessionStorage.removeItem('signedIn');
            location.hash = 'login';
        } catch {
            page.querySelector('[role=status]').textContent = 'Could not sign out. Try again.';
        }
    };
}
