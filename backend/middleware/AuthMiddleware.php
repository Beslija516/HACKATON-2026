<?php

// Use on a route: ->addMiddleware(new AuthMiddleware()) or new AuthMiddleware('company')
// After it, Flight::get('user') is the logged-in user's row.
class AuthMiddleware
{
    public function __construct(private ?string $accountType = null)
    {
    }

    public function before(): void
    {
        AuthService::startSession();
        $id = $_SESSION['user_id'] ?? null;
        $user = $id === null ? null : (new UserDao())->getById($id);
        if ($user === null) {
            Flight::jsonHalt(['error' => 'Please log in.'], 401);
        }
        if ($this->accountType !== null && $user['account_type'] !== $this->accountType) {
            Flight::jsonHalt(['error' => 'Your account type cannot do this.'], 403);
        }
        Flight::set('user', $user);
    }
}
