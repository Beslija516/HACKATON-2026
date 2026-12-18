import { people, card } from './people.js';
import { discover } from './person.js';
export function show(page, preview) {
    if (!preview) return discover(page);
    const [query,cert,years,city] = page.querySelectorAll('input,select');
    const grid = page.querySelector('.grid');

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
            item.innerHTML = card(person,cert.value);
            const link = document.createElement('a');
            link.className = 'action secondary';
            link.href = '#profile?id=' + people.indexOf(person);
            link.textContent = 'View profile →';
            item.append(link);
            grid.append(item);
        }
    }
    page.oninput = render;
    render();
}
