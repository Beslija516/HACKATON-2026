import { candidates } from './demo-hiring.js';

export function show(page) {
    const hired = candidates.filter(candidate => candidate.state === 'Hired');
    const count = new Set(hired.map(candidate => candidate.person)).size;
    page.querySelector('#hire-count').textContent = count;
    page.querySelector('#hire-label').textContent = (count === 1 ? 'Person' : 'People') + ' hired through CertTrack';
}
