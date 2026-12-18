import { api } from './api.js';

const statuses = { available: 'Available', open_to_offers: 'Open to offers', unavailable: 'Unavailable' };
const modes = { remote: 'Remote', on_site: 'On site', both: 'Remote or on site' };

function make(tag, text, className) {
    const element = document.createElement(tag);
    if (text) element.textContent = text;
    if (className) element.className = className;
    return element;
}
function years(count) {
    return count + (count === 1 ? ' year' : ' years');
}
function face(profile) {
    if (!profile.photo_url) return make('span', profile.name.split(' ').slice(0, 2).map(part => part[0]).join(''), 'avatar');
    const photo = make('img', '', 'avatar');
    photo.src = profile.photo_url;
    photo.alt = profile.name;
    return photo;
}
function head(profile) {
    const row = make('div', '', 'row');
    const notes = make('span', '', 'tags');
    if (profile.demo) notes.append(make('span', 'Demo', 'tag blue'));
    notes.append(make('span', statuses[profile.work_status], 'tag'));
    row.append(face(profile), notes);
    return row;
}
function facts(profile) {
    const box = make('div', '', 'tags');
    const place = [profile.city, modes[profile.work_mode]].filter(Boolean).join(' · ');
    for (const text of [...profile.work_fields.map(field => field.name + ' · ' + years(field.years)), place]) {
        box.append(make('span', text, 'tag blue'));
    }
    return box;
}

// Discover: everyone with a finished profile.
export async function discover(page) {
    const people = await api('/users');
    const [query, certificate, experience, city] = page.querySelectorAll('input,select');
    const grid = page.querySelector('.grid');
    page.querySelector('.hero small').textContent = 'DISCOVER';
    const options = (select, values) => [...new Set(values)].sort().forEach(value => select.add(new Option(value, value)));
    options(certificate, people.flatMap(person => person.certificates.map(item => item.title)));
    options(city, people.map(person => person.city));

    function render() {
        const words = query.value.trim().toLowerCase();
        const matches = people.filter(person =>
            [person.name, person.bio, ...person.work_fields.map(field => field.name), ...person.certificates.map(item => item.title)]
                .join(' ').toLowerCase().includes(words) &&
            (!certificate.value || person.certificates.some(item => item.title === certificate.value)) &&
            person.work_fields.some(field => field.years >= Number(experience.value)) &&
            (!city.value || person.city === city.value));
        page.querySelector('h2').textContent = matches.length + (matches.length === 1 ? ' person' : ' people');
        grid.replaceChildren(...matches.map(person => {
            const card = make('article');
            const link = make('a', 'View profile →', 'action secondary');
            link.href = '#profile?id=' + person.user_id;
            const list = make('div', '', 'tags');
            list.append(...person.certificates.map(item => make('span', item.title, 'tag cert')));
            card.append(head(person), make('h2', person.name), make('p', person.bio, 'muted'), facts(person), list, link);
            return card;
        }));
        if (!matches.length) grid.textContent = 'No matches. Try fewer filters.';
    }
    page.oninput = render;
    render();
}

// Someone else's profile, with their certificates and diplomas.
export async function person(page, id) {
    const profile = await api('/users/' + encodeURIComponent(id));
    window.scrollTo(0, 0);
    const back = make('a', '← Discover');
    back.href = '#home';
    const about = make('article');
    const badges = make('div', '', 'tags');
    for (const badge of profile.badges) {
        badges.append(make('span', badge.label + (badge.kind === 'certificate' && !badge.verified ? ' · not checked yet' : ''), badge.verified ? 'tag' : 'tag blue'));
    }
    about.append(head(profile), make('h1', profile.name), make('p', profile.bio), facts(profile), badges);

    const side = make('div');
    const grid = make('div', '', 'grid');
    for (const item of profile.certificates) {
        const card = make('article', '', 'certificate');
        if (item.image_url) {
            const link = make('a');
            link.href = item.image_url;
            link.target = '_blank';
            link.rel = 'noopener';
            const image = make('img');
            image.src = item.image_url;
            image.alt = item.title;
            link.append(image);
            card.append(link);
        }
        // Never show a certificate as fine unless it was checked.
        card.append(make('strong', item.title), make('p', item.work_field, 'muted'),
            make('span', item.checked ? 'Checked' : 'Not checked yet', item.checked ? 'ready' : 'needs_look'));
        if (!item.image_url) card.append(make('p', 'The owner keeps the image private.', 'muted'));
        grid.append(card);
    }
    if (!profile.certificates.length) grid.textContent = 'No certificates yet.';
    side.append(make('h2', 'Certificates and diplomas'), grid);
    const split = make('div', '', 'split');
    split.append(about, side);
    page.replaceChildren(back, split);
}
