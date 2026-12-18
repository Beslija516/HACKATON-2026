<?php

// Your own profile. Every change returns the whole updated profile.
// missing lists what still has to be filled in before the rest of the app opens.
Flight::group('/api/profile', function () {
    $sendProfile = function (int $code = 200) {
        Flight::json((new ProfileService())->getOwn(Flight::get('user')['user_id']), $code);
    };

    Flight::route('GET /', fn() => $sendProfile());

    // JSON, any of: name, bio, work_status, city, work_mode
    Flight::route('PATCH /', function () use ($sendProfile) {
        (new ProfileService())->update(Flight::get('user')['user_id'], Flight::request()->data->getData());
        $sendProfile();
    });

    // JSON: {"work_fields": [{"work_field_id": 26, "years": 5}]}, at most 3
    Flight::route('PUT /work-fields', function () use ($sendProfile) {
        (new ProfileService())->setWorkFields(Flight::get('user')['user_id'], Flight::request()->data->work_fields);
        $sendProfile();
    });

    // JSON: {"badges": ["years_on_app", "city"]}, from available_badges
    Flight::route('PUT /badges', function () use ($sendProfile) {
        (new ProfileService())->setBadges(Flight::get('user')['user_id'], Flight::request()->data->badges);
        $sendProfile();
    });

    Flight::route('GET /photo', function () {
        (new ImageService())->send(Flight::get('user')['photo']);
    });
    // Form field: image
    Flight::route('POST /photo', function () use ($sendProfile) {
        (new ProfileService())->setPhoto(Flight::get('user'), $_FILES['image'] ?? null);
        $sendProfile();
    });
    Flight::route('DELETE /photo', function () use ($sendProfile) {
        (new ProfileService())->removePhoto(Flight::get('user'));
        $sendProfile();
    });

    // Form fields: image, title, work_field_id, standard_id (optional, gives a badge)
    Flight::route('POST /certificates', function () use ($sendProfile) {
        (new ProfileService())->addCertificate(Flight::get('user')['user_id'], Flight::request()->data->getData(), $_FILES['image'] ?? null);
        $sendProfile(201);
    });
    // JSON, any of: hidden, shared. Both true or false. shared lets other people open the image.
    Flight::route('PATCH /certificates/@id:[0-9]+', function (string $id) use ($sendProfile) {
        $found = (new ProfileService())->changeCertificate(Flight::get('user')['user_id'], (int) $id, Flight::request()->data->getData());
        $found ? $sendProfile() : Flight::notFound();
    });
    Flight::route('DELETE /certificates/@id:[0-9]+', function (string $id) use ($sendProfile) {
        $found = (new ProfileService())->removeCertificate(Flight::get('user')['user_id'], (int) $id);
        $found ? $sendProfile() : Flight::notFound();
    });
    // The owner can always open the image
    Flight::route('GET /certificates/@id:[0-9]+/image', function (string $id) {
        $certificate = (new UserCertificateDao())->getOwn(Flight::get('user')['user_id'], (int) $id);
        (new ImageService())->send($certificate['file'] ?? null);
    });
}, [new AuthMiddleware(completeProfile: false)]);

// Other people's profiles, for anyone who is logged in and has finished their own
Flight::group('/api/users', function () {
    Flight::route('GET /', fn() => Flight::json((new ProfileService())->getPeople()));
    // Only if the owner shares this certificate
    Flight::route('GET /@id:[0-9]+/certificates/@certificate:[0-9]+/image', function (string $id, string $certificate) {
        (new ImageService())->send((new ProfileService())->getSharedFile((int) $id, (int) $certificate));
    });
    Flight::route('GET /@id:[0-9]+', function (string $id) {
        $profile = (new ProfileService())->getPublic((int) $id);
        $profile === null ? Flight::notFound() : Flight::json($profile);
    });
    Flight::route('GET /@id:[0-9]+/photo', function (string $id) {
        (new ImageService())->send((new UserDao())->getById((int) $id)['photo'] ?? null);
    });
}, [new AuthMiddleware()]);

// The choices for the profile forms
Flight::route('GET /api/profile-options', function () {
    Flight::json([
        'account_types' => AuthService::ACCOUNT_TYPES,
        'work_statuses' => ProfileService::WORK_STATUSES,
        'work_modes' => ProfileService::WORK_MODES,
        'certificate_standards' => (new UserCertificateDao())->getStandards(),
    ]);
})->addMiddleware(new AuthMiddleware(completeProfile: false));
