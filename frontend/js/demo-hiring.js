import { people } from './people.js';

export const jobs = ['Site supervision', 'Security audit', 'Safety training'];
export const candidates = [
    { person: people[4], job: jobs[0], state: 'Awaiting review' },
    { person: people[2], job: jobs[1], state: 'Awaiting review' },
    { person: people[1], job: jobs[2], state: 'Hired' }
];
