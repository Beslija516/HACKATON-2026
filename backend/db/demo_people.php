<?php

// Made-up people for the demo, next to the contractors in sample-pack/. Everything here is fictional.
// Photos are in uploads/profiles/, certificates in uploads/certificates/ and marked DEMO.
// Each certificate is title => [file, badge from certificate_standards or null]
return [
    // photo, name, account type, city, work mode, field of work, years, bio, certificates
    ['lina-park', 'Lejla Hadžić', 'contractor', 'Sarajevo', 'both', 'Quality Testing', 8, 'I help production teams prepare for quality audits.', [
        'ISO 9001 Lead Auditor' => ['lejla-iso-9001', 'ISO 9001 Quality'],
        'ISO 14001 Internal Auditor' => ['lejla-iso-14001', 'ISO 14001 Environment'],
    ]],
    ['robert-whitman', 'Amar Kovač', 'contractor', 'Mostar', 'on_site', 'Health and Safety', 12, 'I coordinate site safety and train new crews.', [
        'ISO 45001 Safety Management' => ['amar-iso-45001', 'ISO 45001 Health and Safety'],
        'First Aid Certificate' => ['amar-first-aid', null],
    ]],
    ['emma-larsen', 'Ena Marić', 'contractor', 'Tuzla', 'remote', 'Information Technology (IT)', 4, 'I review information security processes.', [
        'ISO 27001 Foundation' => ['ena-iso-27001', 'ISO 27001 Information Security'],
        'Diploma in Information Technology' => ['ena-diploma', null],
    ]],
    ['lucas-moreno', 'Tarik Alić', 'contractor', 'Zenica', 'on_site', 'Quality Testing', 6, 'I audit supplier quality systems.', [
        'ISO 9001 Internal Auditor' => ['tarik-iso-9001', 'ISO 9001 Quality'],
        'Diploma in Mechanical Engineering' => ['tarik-diploma', null],
    ]],
    ['anna-keller', 'Mia Begić', 'contractor', 'Sarajevo', 'on_site', 'Construction', 3, 'I supervise on-site installation teams.', [
        'First Aid Certificate' => ['mia-first-aid', null],
    ]],
    ['oliver-grant', 'Dino Babić', 'contractor', 'Mostar', 'both', 'Environment and Waste Management', 10, 'I support environmental compliance projects.', [
        'ISO 14001 Lead Auditor' => ['dino-iso-14001', 'ISO 14001 Environment'],
        'Diploma in Environmental Science' => ['dino-diploma', null],
    ]],
    ['claire-dupont', 'Claire Dupont', 'contractor', 'Sarajevo', 'remote', 'Marketing and Advertising', 7, 'I plan and run campaigns for small companies.', [
        'Diploma in Marketing' => ['claire-diploma', null],
    ]],
    ['frank-holt', 'Frank Holt', 'vendor', 'Banja Luka', 'on_site', 'Food and Catering', 15, 'My kitchen team caters for sites and events.', [
        'HACCP Certificate' => ['frank-haccp', 'HACCP'],
        'Food Safety Certificate' => ['frank-food-safety', 'Food Safety'],
    ]],
    ['mia-tanaka', 'Mia Tanaka', 'volunteer', 'Sarajevo', 'both', 'Graphic Design', 5, 'I volunteer as a designer for local events.', [
        'Diploma in Graphic Design' => ['tanaka-diploma', null],
    ]],
];
