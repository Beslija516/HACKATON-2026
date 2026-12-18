<?php

// Use on a route: ->addMiddleware(new AuthMiddleware()) or new AuthMiddleware('company')
// It also asks for a finished profile, unless completeProfile is false.
// After it, Flight::get('user') is the logged-in user's row.
class AuthMiddleware
{
    public function __construct(private ?string $accountType = null, private bool $completeProfile = true)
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
        if ($this->completeProfile && (new ProfileService())->missing($user) !== []) {
            Flight::jsonHalt(['error' => 'Finish your profile first.'], 403);
        }
        Flight::set('user', $user);
    }
}
