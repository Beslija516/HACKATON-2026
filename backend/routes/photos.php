<?php

// Demo profile photos from uploads/profiles/, for example /api/photos/daniel-okafor
Flight::route('GET /api/photos/@name:[a-z-]+', function (string $name) {
    (new ImageService())->send("profiles/$name.png");
})->addMiddleware(new AuthMiddleware(completeProfile: false));
