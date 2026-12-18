<?php

// Open without signing in, because registration needs it.
// Fields of work for the searchable dropdown. All of them, or only matches: ?search=tech
Flight::route('GET /api/work-fields', function () {
    $search = Flight::request()->query->search;
    Flight::json((new WorkFieldService())->search(is_string($search) ? $search : ''));
});
