<?php

// Only for people who are logged in and have finished their profile.
// Filters: ?search= &work_field_id= &city= &work_mode= &salary_per=&min_salary= &from= &to= &user_id=
Flight::route('GET /api/jobs', function () {
    Flight::json((new JobService())->search(Flight::get('user')['user_id'], Flight::request()->query->getData()));
})->addMiddleware(new AuthMiddleware());

// Also has applied, and certificate_check: which required certificates this person has on their profile
Flight::route('GET /api/jobs/@id:[0-9]+', function (string $id) {
    $job = (new JobApplicationService())->getJob(Flight::get('user'), (int) $id);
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

// Everyone except companies. JSON, optional: message. Returns the job, as above.
// Applying with a missing certificate is allowed. The company sees the same certificate_check.
Flight::route('POST /api/jobs/@id:[0-9]+/apply', function (string $id) {
    $message = Flight::request()->data->message;
    $job = (new JobApplicationService())->apply(Flight::get('user'), (int) $id, $message);
    $job === null ? Flight::notFound() : Flight::json($job, 201);
})->addMiddleware(new AuthMiddleware());

// Withdraw an application
Flight::route('DELETE /api/jobs/@id:[0-9]+/apply', function (string $id) {
    (new JobApplicationDao())->delete((int) $id, Flight::get('user')['user_id']) ? Flight::json(['ok' => true]) : Flight::notFound();
})->addMiddleware(new AuthMiddleware());

// Who applied, only for the company that posted the job
Flight::route('GET /api/jobs/@id:[0-9]+/applications', function (string $id) {
    $applications = (new JobApplicationService())->getApplications(Flight::get('user')['user_id'], (int) $id);
    $applications === null ? Flight::notFound() : Flight::json($applications);
})->addMiddleware(new AuthMiddleware('company'));
