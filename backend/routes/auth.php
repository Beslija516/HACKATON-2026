<?php

// JSON: email, password, name, account_type, accept_terms (must be true). Also logs in. Returns the profile.
Flight::route('POST /api/signup', function () {
    $id = (new AuthService())->signUp(Flight::request()->data->getData());
    Flight::json((new ProfileService())->getOwn($id), 201);
});

// JSON: email, password. Returns the profile.
Flight::route('POST /api/login', function () {
    $id = (new AuthService())->logIn(Flight::request()->data->getData());
    Flight::json((new ProfileService())->getOwn($id));
});

Flight::route('POST /api/logout', function () {
    (new AuthService())->logOut();
    Flight::json(['ok' => true]);
});
