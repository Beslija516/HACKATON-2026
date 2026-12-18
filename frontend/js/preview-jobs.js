import { jobs } from './demo-hiring.js';

const fields = ['Construction','IT','Safety'];
const listings = jobs.map((title,index) => ({
    job_id:index+1, user_id:1, title, company:'CertTrack Demo', description:title,
    work_field:fields[index], work_field_id:String(index+1), city:['Sarajevo','Mostar','Tuzla'][index],
    work_mode:index===1?'remote':'on_site', salary:null, people_needed:1,
    required_certificates:[], certificate_check:[], applied:false
}));
let nextId = listings.length + 1;

export function picker() {
    const element = document.createElement('select');
    element.required = true;
    element.add(new Option('Choose field',''));
    fields.forEach((field,index) => element.add(new Option(field,String(index+1))));
    return {element,input:element,get value() {return element.value;}};
}

export async function request(path, options={}) {
    const employer = sessionStorage.plan === 'paid' && sessionStorage.mode === 'Employer';
    if (path === '/profile') return {user_id:employer?1:2,account_type:employer?'company':'contractor'};
    if (path === '/certificate-types') return {'First Aid Certificate':'safety','Hot Work Certificate':'safety'};
    if (path === '/profile-options') return {certificate_standards:[]};
    if (path.startsWith('/jobs?')) {
        const q = Object.fromEntries(new URLSearchParams(path.split('?')[1]));
        return listings.filter(job =>
            [job.title,job.description,job.company].join(' ').toLowerCase().includes(q.search.toLowerCase()) &&
            (job.city||'').toLowerCase().includes(q.city.toLowerCase()) &&
            (!q.work_field_id || q.work_field_id === job.work_field_id) &&
            (!q.work_mode || [q.work_mode,'both'].includes(job.work_mode)) &&
            (!q.from || job.start_date >= q.from) && (!q.to || job.end_date <= q.to) &&
            (!q.min_salary || job.salary_per === q.salary_per && Number(job.salary) >= Number(q.min_salary))
        );
    }
    const [, ,id, action] = path.split('/');
    const job = listings.find(item => String(item.job_id) === id);
    if (action === 'applications') return job.applied ? [{profile:{name:'Demo employee',work_fields:[]},message:job.message,certificate_check:job.certificate_check}] : [];
    if (action === 'apply') job.applied = false;
    else if (options.method === 'DELETE' && job) listings.splice(listings.indexOf(job),1);
    return job;
}

export async function submit(path,data) {
    if (path.endsWith('/apply')) {
        const job = await request(path.slice(0,-6));
        job.applied = true;
        job.message = data.message;
        return;
    }
    if (data.end_date < data.start_date) throw Error('Check the job dates.');
    listings.unshift({...data,job_id:nextId++,user_id:1,company:'CertTrack Demo',
        work_field:fields[Number(data.work_field_id)-1],salary:data.salary || null,
        people_needed:Number(data.people_needed),applied:false,
        certificate_check:data.required_certificates.map(certificate => ({certificate,status:'not_checked'}))
    });
}
