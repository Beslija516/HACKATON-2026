// Fictional directory, separate from contractor compliance records.
export const people = [
    ['Lejla Hadžić','Quality auditor','Sarajevo',8,['ISO 9001','ISO 14001'],'I help production teams prepare for quality audits.',true,'lina-park'],
    ['Amar Kovač','Safety engineer','Mostar',12,['ISO 45001','First aid'],'I coordinate site safety and train new crews.',true,'robert-whitman'],
    ['Ena Marić','IT consultant','Tuzla',4,['ISO 27001'],'I review information security processes.',false,'emma-larsen'],
    ['Tarik Alić','Quality auditor','Zenica',6,['ISO 9001'],'I audit supplier quality systems.',true,'lucas-moreno'],
    ['Mia Begić','Site supervisor','Sarajevo',3,['First aid'],'I supervise on-site installation teams.',false,'anna-keller'],
    ['Dino Babić','Environmental engineer','Mostar',10,['ISO 14001'],'I support environmental compliance projects.',true,'oliver-grant']
];
export function certificateBadge(type,selected='') {
    const level = !selected ? '' : type === selected ? 'match' : 'other';
    const label = level === 'match' ? 'Matches filter' : level === 'other' ? 'Other certificate' : 'Certificate';
    return '<span class="tag cert '+level+'" title="'+label+'">'+
        '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" role="img" aria-label="'+label+'">'+
        '<circle cx="12" cy="9" r="7"/><path d="M8 15 6 22l6-3 6 3-2-7"/>'+
        (level === 'match' ? '<path d="M12 5v8M8 9h8M9 6l6 6M9 12l6-6"/>' : '<circle cx="12" cy="9" r="2"/>')+
        '</svg>'+type+'</span>';
}
// Live Server has no backend, so there the photos come straight from the folder.
const photoUrl = photo => location.port === '5500' ? '../backend/uploads/profiles/' + photo + '.png' : 'api/photos/' + photo;
export function card([name,role,city,years,certs,bio,verified,photo],selected) {
    const initials = name.split(' ').map(s=>s[0]).join('');
    const preview = location.port === '5500' && location.pathname.startsWith('/frontend/');
    const avatar = photo && !preview
        ? '<img class="avatar" width="54" height="54" src="'+photoUrl(photo)+'" alt="">'
        : '<span class="avatar">'+initials+'</span>';
    return '<div class="row">'+avatar+
        (verified?'<span class="tag">✓ Verified</span>':'<small>Pending review</small>')+
        '</div><h2 class="tags">'+name+'</h2><strong>'+role+'</strong><p class="muted">'+bio+
        '</p><div class="tags"><span class="tag blue">⌖ '+city+'</span><span class="tag blue">'+years+
        ' years in field</span></div><hr><div class="tags">'+certs.map(c=>certificateBadge(c,selected)).join('')+'</div>';
}
