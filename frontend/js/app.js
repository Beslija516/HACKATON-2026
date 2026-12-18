const page = document.querySelector('#page');
const routes = ['welcome','home','profile','login','register','dashboard','upload','review','jobs'];
// Pages for everyone. All others need a signed-in account. Review has its own sign-in.
const open = ['welcome','login','register','review'];
let openNumber = 0;

// VS Code Live Server serves this directory as static files without Flight.
function isPreview() {
    return ['localhost','127.0.0.1','[::1]'].includes(location.hostname)
        && location.port === '5500' && location.pathname.startsWith('/frontend/');
}
async function isSignedIn() {
    const response = await fetch('api/profile');
    return response.status !== 401;
}
function toWelcome() {
    sessionStorage.removeItem('signedIn');
    page.replaceChildren();
    location.replace('#welcome'); // replace, so the Back button doesn't return to the closed page
}
async function openPage() {
    const opening = ++openNumber;
    const requested = location.hash.slice(1).split('?')[0];
    const name = routes.includes(requested) ? requested : 'welcome';
    if (!open.includes(name) && !isPreview() && !await isSignedIn()) return toWelcome();
    if (opening !== openNumber) return; // another page was opened meanwhile
    document.body.classList.toggle('no-navigation', name === 'welcome');
    // People who are signed in don't get sent back to the welcome page, which has no menu.
    document.querySelector('.brand').hash = sessionStorage.signedIn === 'yes' ? '#home' : '#welcome';
    for (const link of document.querySelectorAll('nav a')) {
        const active = link.hash === location.hash;
        link.classList.toggle('active', active);
        if (active) link.setAttribute('aria-current','page');
        else link.removeAttribute('aria-current');
    }
    const root = document.createElement('section');
    const loading = document.createElement('p');
    loading.setAttribute('role','status');
    loading.textContent = 'Loading…';
    page.replaceChildren(loading,root);
    try {
        const [script,response] = await Promise.all([
            import('./' + name + '.js'), fetch('views/' + name + '.html')
        ]);
        if (!response.ok) throw Error('Page unavailable');
        const template = await response.text();
        if (!root.isConnected) return;
        root.innerHTML = template;
        document.title = (root.querySelector('h1')?.textContent || 'Profile') + ' | CertTrack';
        page.focus();
        await script.show(root, isPreview());
    } catch (error) {
        if (error.status === 401) return toWelcome();
        root.innerHTML = '<p role="alert">Could not load this page.</p><button>Try again</button>';
        if (error.status === 403) root.querySelector('p').textContent = error.message;
        root.querySelector('button').onclick = openPage;
    } finally {
        loading.remove();
    }
}
window.addEventListener('hashchange', openPage);
openPage();
