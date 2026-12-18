<?php

class ReviewMiddleware
{
    public function before(): void
    {
        AuthService::startSession();
        $email = $_SESSION['staff_email'] ?? '';
        $hash = Flight::get('config')['review_staff'][$email] ?? null;
        if (!$email || isset($_SESSION['user_id']) || !is_string($hash) || $hash === ''
            || !hash_equals(hash('sha256', $hash), $_SESSION['staff_version'] ?? '')) {
            Flight::jsonHalt(['error' => 'Staff sign-in required.'], 403);
        }
    }
}