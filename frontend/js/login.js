import { api } from './api.js';

export function send(path, data, method = 'POST') {
    return api(path, {method, headers: {'Content-Type':'application/json'}, body:JSON.stringify(data)});
}

export function signedIn() {
    sessionStorage.removeItem('staffSession');
    sessionStorage.removeItem('plan');
    sessionStorage.removeItem('mode');
    sessionStorage.signedIn = 'yes';
    location.hash = 'profile';
}

export function show(page, preview) {
    const form = page.querySelector('form');
    const status = form.querySelector('[role=status]');
    const button = form.querySelector('button');
    if (preview) {
        status.textContent = 'Preview only · Sign-in requires the CertTrack server.';
        form.onsubmit = event => {
            event.preventDefault();
            status.innerHTML = 'Credentials were not sent. <a href="http://localhost:8000/#login">Open CertTrack sign-in →</a>';
        };
        return;
    }
    form.onsubmit = async event => {
        event.preventDefault();
        button.disabled = true;
        status.textContent = 'Signing in…';
        try {
            await send('/login', Object.fromEntries(new FormData(form)));
            signedIn();
        } catch (error) {
            status.textContent = error instanceof SyntaxError ? 'Sign-in unavailable.' : error.message;
        } finally {
            button.disabled = false;
        }
    };
}
