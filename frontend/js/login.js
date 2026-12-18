export function show(page) {
    page.querySelector('form').onsubmit = event => {
        event.preventDefault();
        sessionStorage.plan = page.querySelector('select').value;
        sessionStorage.mode = sessionStorage.plan === 'paid' ? 'Employer' : 'Employee';
        location.hash = 'profile';
    };
}
