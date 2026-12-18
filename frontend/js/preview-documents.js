import { people } from './people.js';
import { evidence } from './evidence.js';
import { reviewForm } from './review-form.js';

export const contractors = people.map(([full_name,role],i) => ({contractor_id:String(i),full_name,role}));
export const types = {'Hot Work Certificate':'safety','First Aid Certificate':'safety','Driver Licence':'licence'};
const documents = [];
const images = new Map();
export const imageFor = doc => images.get(doc.upload_id);

export function add(data) {
    const doc = {
        upload_id:'Demo-' + (documents.length + 1),
        contractor_id:data.get('contractor_id'),
        declared_type:data.get('declared_type'),
        reading:null, review:null
    };
    images.set(doc.upload_id,URL.createObjectURL(data.get('image')));
    documents.unshift(doc);
    return doc;
}

// Only this practice sheet has sample evidence. Local uploads begin unread.
const sample = new FormData();
sample.set('contractor_id',contractors[0].contractor_id);
sample.set('declared_type',Object.keys(types)[0]);
const sheet = document.createElement('canvas');
sheet.width = 760;
sheet.height = 550;
const pen = sheet.getContext('2d');
pen.fillStyle = '#f4faf7';
pen.fillRect(0,0,760,550);
pen.strokeStyle = '#006b60';
pen.strokeRect(22,22,716,506);
pen.fillStyle = '#103e42';
const lines = ['DEMO · SAMPLE ONLY',sample.get('declared_type'),'Holder: '+contractors[0].full_name,'Issue date: —','Verified by: __________________'];
lines.forEach((text,i) => {
    pen.font = i === 1 ? 'bold 42px system-ui' : '28px system-ui';
    pen.fillText(text,60,90+i*90);
});
sample.set('image',await new Promise(resolve => sheet.toBlob(resolve)));
const example = add(sample);
example.reading = {
    document_type:{value:lines[1],evidence:lines[1]},
    holder_name:{value:contractors[0].full_name,evidence:lines[2]},
    issue_date:{value:null,evidence:lines[3]},expiry_date:{value:null,evidence:null},
    document_number:{value:null,evidence:null},verified_by:{value:null,evidence:lines[4]},
    unclear:[{field:'issue_date',reason:'Issue date missing.'},{field:'verified_by',reason:'Signature line is blank.'}]
};

export function render(queue,id) {
    queue.replaceChildren();
    for (const doc of documents) {
        const item = document.createElement('details');
        const person = contractors.find(p => p.contractor_id === doc.contractor_id);
        const summary = document.createElement('summary');
        summary.textContent = person.full_name + ' · ' + doc.declared_type + ' · ' + doc.upload_id;
        const badge = document.createElement('span');
        badge.className = 'needs_look';
        badge.textContent = doc.review?.reject ? 'Rejected · Demo' : doc.review ? 'Draft saved' : 'Needs a look';
        summary.append(' ',badge);
        item.append(summary);
        if (doc.review?.reject) {
            const reason = document.createElement('p');
            reason.textContent = doc.review.reject;
            item.append(reason);
        }
        const box = evidence(doc,imageFor(doc));
        const form = reviewForm(doc,types,() => render(queue,doc.upload_id), data => {
            doc.review = data;
        });
        for (const [field,value] of Object.entries(doc.review?.fields || {})) {
            form.elements[field].value = value ?? '';
            const absent = form.elements['absent-'+field];
            if (absent) absent.checked = value === null;
        }
        for (const field of doc.review?.confirm || []) form.elements['confirm-'+field].checked = true;
        form.querySelector('[type=submit]').textContent = 'Save draft';
        box.querySelector('article').append(form);
        item.append(box);
        item.open = id ? doc.upload_id === id : doc === documents[0];
        queue.append(item);
    }
}
