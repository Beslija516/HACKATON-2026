import { people, card } from './people.js';
export function show(page) {
    const [query,cert,years,city] = page.querySelectorAll('input,select');
    const grid = page.querySelector('.grid');
    const dialog = page.querySelector('dialog');
    for (const value of new Set(people.flatMap(p=>p[4]))) cert.add(new Option(value,value));
    for (const value of new Set(people.map(p=>p[2]))) city.add(new Option(value,value));
    function render() {
        grid.replaceChildren();
        const matches = people.filter(([name,role,place,experience,list]) =>
            (name+' '+role+' '+list.join(' ')).toLowerCase().includes(query.value.trim().toLowerCase()) &&
            (!cert.value || list.includes(cert.value)) && experience >= Number(years.value) &&
            (!city.value || city.value === place));
        page.querySelector('h2').textContent = matches.length + ' specialists';
        if (!matches.length) grid.textContent = 'No matches. Try fewer filters.';
        for (const person of matches) {
            const item = document.createElement('article');
            item.innerHTML = card(person,cert.value)+'<button class="secondary">View profile →</button>';
            item.querySelector('button').onclick = () => {
                dialog.innerHTML = card(person,cert.value)+'<p>Demo profile · Verified means at least one valid, checked certificate and no pending reviews.</p><button>Close</button>';
                dialog.querySelector('button').onclick = () => dialog.close();
                dialog.showModal();
            };
            grid.append(item);
        }
    }
    page.oninput = render;
    render();
}
