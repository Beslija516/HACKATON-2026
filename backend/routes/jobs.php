<?php

// Only for people who are logged in and have finished their profile.
// Filters: ?search= &work_field_id= &city= &work_mode= &salary_per=&min_salary= &from= &to= &user_id=
Flight::route('GET /api/jobs', function () {
    Flight::json((new JobService())->search(Flight::request()->query->getData()));
})->addMiddleware(new AuthMiddleware());

Flight::route('GET /api/jobs/@id:[0-9]+', function (string $id) {
    $job = (new JobDao())->getById((int) $id);
    $job === null ? Flight::notFound() : Flight::json($job);
})->addMiddleware(new AuthMiddleware());

// Companies only. JSON: title, description, work_field_id, work_mode, start_date, end_date, and city unless it's remote.
// Optional: working_hours, salary (KM) with salary_per (hour, day, month, job), people_needed,
// required_certificates (names from /api/certificate-types and certificate_standards in /api/profile-options)
Flight::route('POST /api/jobs', function () {
    Flight::json((new JobService())->create(Flight::get('user')['user_id'], Flight::request()->data->getData()), 201);
})->addMiddleware(new AuthMiddleware('company'));

// A company can remove only its own jobs
Flight::route('DELETE /api/jobs/@id:[0-9]+', function (string $id) {
    (new JobDao())->delete((int) $id, Flight::get('user')['user_id']) ? Flight::json(['ok' => true]) : Flight::notFound();
})->addMiddleware(new AuthMiddleware('company'));
