// #upload loads views/upload.html, then runs show() from js/upload.js
const page = document.getElementById('page');

async function openPage() {
    const name = location.hash.slice(1) || 'dashboard';
    if (!/^[a-z-]+$/.test(name)) return;
    try {
        const script = await import(`./${name}.js`);
        const response = await fetch(`views/${name}.html`);
        if (!response.ok) throw new Error(`views/${name}.html not found`);
        page.innerHTML = await response.text();
        await script.show(page);
    } catch (error) {
        console.error(error);
        page.textContent = 'This page could not be loaded.';
    }
}

window.addEventListener('hashchange', openPage);
openPage();
