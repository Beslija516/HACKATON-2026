// Fictional directory, separate from contractor compliance records.
export const people = [
    ['Lejla Hadžić','Quality auditor','Sarajevo',8,['ISO 9001','ISO 14001'],'I help production teams prepare for quality audits.',true,'lina-park'],
    ['Amar Kovač','Safety engineer','Mostar',12,['ISO 45001','First aid'],'I coordinate site safety and train new crews.',true,'robert-whitman'],
    ['Ena Marić','IT consultant','Tuzla',4,['ISO 27001'],'I review information security processes.',false,'emma-larsen'],
    ['Tarik Alić','Quality auditor','Zenica',6,['ISO 9001'],'I audit supplier quality systems.',true,'lucas-moreno'],
    ['Mia Begić','Site supervisor','Sarajevo',3,['First aid'],'I supervise on-site installation teams.',false,'anna-keller'],
    ['Dino Babić','Environmental engineer','Mostar',10,['ISO 14001'],'I support environmental compliance projects.',true,'oliver-grant']
];
export function card([name,role,city,years,certs,bio,verified,photo]) {
    return '<div class="row">'+(photo?'<img class="avatar" src="img/profiles/'+photo+'.png" alt="'+name+'">':'<span class="avatar">'+name.split(' ').map(s=>s[0]).join('')+'</span>')+
        (verified?'<span class="tag">✓ Verified</span>':'<small>Pending review</small>')+
        '</div><h2 class="tags">'+name+'</h2><strong>'+role+'</strong><p class="muted">'+bio+
        '</p><div class="tags"><span class="tag blue">⌖ '+city+'</span><span class="tag blue">'+years+
        ' years in field</span></div><hr><div class="tags">'+certs.map(c=>'<span class="tag">'+c+'</span>').join('')+'</div>';
}
