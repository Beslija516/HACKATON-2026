import { api } from './api.js';

const page = document.querySelector('#page');
const privateRoutes = ['home','profile','dashboard','upload'];
const routes = ['welcome','login','register','review',...privateRoutes];
const preview = ['localhost','127.0.0.1','[::1]'].includes(location.hostname)
    && location.port === '5500' && location.pathname.startsWith('/frontend/');

// member is the signed-in user, or null for guests and staff.
function navigation(member) {
    document.querySelector('.brand').href = member ? '#home' : '#welcome';
    document.querySelector('header nav').hidden = !member;
    document.querySelector('#guest-links').hidden = !!member;
    document.querySelector('nav [data-company]').hidden = member?.account_type !== 'company';
    document.querySelector('#logout').hidden = !member;
    for (const link of document.querySelectorAll('footer [data-private]')) link.hidden = !member;
    for (const link of document.querySelectorAll('nav a')) {
        const active = link.hash === location.hash;
        link.classList.toggle('active', active);
        if (active) link.setAttribute('aria-current','page');
        else link.removeAttribute('aria-current');
    }
}

function toWelcome() {
    navigation(null);
    sessionStorage.removeItem('signedIn');
    location.replace('#welcome');
}

async function openPage() {
    const requested = location.hash.slice(1).split('?')[0];
    const name = routes.includes(requested) ? requested : 'welcome';
    const restricted = privateRoutes.includes(name);
    const root = document.createElement('section');
    const loading = document.createElement('p');
    loading.setAttribute('role','status');
    loading.textContent = 'Loading…';
    page.replaceChildren(loading,root);
    document.body.classList.toggle('no-navigation', name === 'welcome'); // the welcome page has no menu
    if (!restricted && name !== 'review') navigation(null);
    try {
        if (restricted) {
            if (preview) return toWelcome();
            const member = await api('/profile',{cache:'no-store'});
            if (!root.isConnected) return;
            navigation(member);
        } else if (name === 'review' && !preview) {
            // Companies review here with their own account, staff sign in on the page itself.
            const member = await api('/profile',{cache:'no-store'}).catch(() => null);
            if (!root.isConnected) return;
            navigation(member);
        }
        const [script,response] = await Promise.all([
            import('./' + name + '.js'), fetch('views/' + name + '.html')
        ]);
        if (!response.ok) throw Error('Page unavailable');
        const template = await response.text();
        if (!root.isConnected) return;
        root.innerHTML = template;
        document.title = (root.querySelector('h1')?.textContent || 'Profile') + ' | CertTrack';
        page.focus();
        await script.show(root, preview);
    } catch (error) {
        if (!root.isConnected) return;
        if (error.status === 401) return toWelcome();
        root.innerHTML = '<p role="alert">Could not load this page.</p><button>Try again</button>';
        if (error.status === 403) root.querySelector('p').textContent = error.message;
        root.querySelector('button').onclick = openPage;
    } finally {
        loading.remove();
    }
}

document.querySelector('#logout').onclick = async event => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
        await api('/logout',{method:'POST'});
        page.replaceChildren();
        toWelcome();
    } catch {
        button.textContent = 'Retry sign out';
    } finally {
        button.disabled = false;
    }
};

window.addEventListener('hashchange', openPage);
window.addEventListener('pageshow', event => {
    if (event.persisted) openPage();
});
openPage();