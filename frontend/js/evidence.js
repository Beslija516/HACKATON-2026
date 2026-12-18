export function evidence(doc, imageUrl) {
    const box = document.createElement('div');
    box.className = 'split';
    box.innerHTML = '<a target="_blank" rel="noopener"><img loading="lazy" decoding="async"></a><article></article>';
    const image = box.querySelector('img');
    image.src = imageUrl ?? ('api/uploads/' + encodeURIComponent(doc.upload_id) + '/image');
    image.alt = doc.declared_type;
    image.parentElement.href = image.src;
    function line(tag,text) {
        const element = document.createElement(tag);
        element.textContent = text;
        box.querySelector('article').append(element);
        return element;
    }
    line('h3',doc.upload_id + ' · Declared as ' + doc.declared_type);
    if (!doc.reading) {
        line('p','No reading available. Needs a look.');
        return box;
    }
    for (const field of ['document_type','holder_name','document_number','issue_date','expiry_date','verified_by']) {
        const data = doc.reading[field];
        line('strong',field.replaceAll('_',' ') + ' · ' + (data?.value ?? '—'));
        line('p',data?.evidence || 'No evidence recorded').className = 'muted';
    }
    for (const issue of doc.reading.unclear) {
        line('p',issue.field + ' · ' + issue.reason).className = 'needs_look';
    }
    return box;
}
