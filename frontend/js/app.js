const page = document.querySelector('#page');
const routes = ['home','profile','login','register','dashboard','upload','review'];
async function openPage() {
    const requested = location.hash.slice(1).split('?')[0];
    const name = routes.includes(requested) ? requested : 'home';
    for (const link of document.querySelectorAll('nav a')) {
        const active = link.hash === location.hash || (!requested && link.hash === '#home');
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
        // VS Code Live Server serves this directory as static files without Flight.
        const preview = ['localhost','127.0.0.1','[::1]'].includes(location.hostname)
            && location.port === '5500' && location.pathname.startsWith('/frontend/');
        if (preview && ['review','upload'].includes(name)) {
            const notice = document.createElement('p');
            notice.setAttribute('role','status');
            notice.textContent = 'Currently unavailable.';
            const link = document.createElement('a');
            link.className = 'action';
            link.href = 'http://localhost:8000/#' + name;
            link.textContent = 'Open in CertTrack';
            root.replaceChildren(root.querySelector('h1'),notice,link);
            return;
        }
        await script.show(root, preview);
    } catch (error) {
        if (error.status === 401) {
            location.hash = 'login';
            return;
        }

        root.innerHTML = '<p role="alert">Could not load this page.</p><button>Try again</button>';
        if (error.status === 403) root.querySelector('p').textContent = error.message;
        root.querySelector('button').onclick = openPage;
    } finally {
        loading.remove();
    }
}
window.addEventListener('hashchange', openPage);
openPage();
