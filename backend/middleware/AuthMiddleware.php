<?php

// Use on a route: ->addMiddleware(new AuthMiddleware()) or new AuthMiddleware('company')
// Login has to set $_SESSION['user'] = ['user_id' => ..., 'account_type' => ...]
class AuthMiddleware
{
    public function __construct(private ?string $accountType = null)
    {
    }

    public function before(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            Flight::jsonHalt(['error' => 'Please log in.'], 401);
        }
        if ($this->accountType !== null && $user['account_type'] !== $this->accountType) {
            Flight::jsonHalt(['error' => 'Your account type cannot do this.'], 403);
        }
    }
}
