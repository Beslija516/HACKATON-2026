const page = document.querySelector('#page');
async function openPage() {
    const name = location.hash.slice(1).split('?')[0] || 'home';
    if (!/^[a-z-]+$/.test(name)) return;
    for (const link of document.querySelectorAll('nav a')) {
        link.classList.toggle('active', link.hash === location.hash || (!location.hash && link.hash === '#home'));
    }
    const root = document.createElement('section');
    page.replaceChildren(root);
    try {
        const script = await import('./' + name + '.js');
        const response = await fetch('views/' + name + '.html');
        if (!response.ok) throw Error('Page unavailable');
        root.innerHTML = await response.text();
        await script.show(root);
    } catch (error) {
        console.error(error);
        root.append('Unable to load data. Check the server and try again.');
    }
}
window.addEventListener('hashchange', openPage);
openPage();
