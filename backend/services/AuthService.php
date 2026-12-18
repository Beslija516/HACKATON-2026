<?php

class AuthService
{
    public const ACCOUNT_TYPES = ['contractor', 'vendor', 'volunteer', 'company'];

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'use_strict_mode' => true,
            ]);
        }
    }

    /** Creates the account and logs in. Returns the user's id. */
    public function signUp(array $data): int
    {
        $email = $this->email($data);
        $password = $data['password'] ?? null;
        $type = $data['account_type'] ?? null;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            throw new InputException('Enter a valid email.');
        }
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            throw new InputException('The password must be 8 to 72 characters.');
        }
        if (!in_array($type, self::ACCOUNT_TYPES, true)) {
            throw new InputException('Choose an account type.');
        }
        $name = ProfileService::text($data['name'] ?? null, 100, 'name');
        if ($name === null) {
            throw new InputException('Enter your name.');
        }
        if (($data['accept_terms'] ?? null) !== true) {
            throw new InputException('You must agree to the terms and conditions.');
        }
        $dao = new UserDao();
        if ($dao->getByEmail($email) !== null) {
            throw new InputException('This email already has an account.');
        }
        $id = $dao->insert($email, password_hash($password, PASSWORD_DEFAULT), $type, $name);
        $this->remember($id);
        return $id;
    }

    public function logIn(array $data): int
    {
        $user = (new UserDao())->getByEmail($this->email($data));
        $password = $data['password'] ?? null;
        if ($user === null || !is_string($password) || !password_verify($password, $user['password_hash'])) {
            throw new InputException('Wrong email or password.');
        }
        $this->remember($user['user_id']);
        return $user['user_id'];
    }

    public function logOut(): void
    {
        self::startSession();
        $_SESSION = [];
        session_destroy();
    }

    private function remember(int $userId): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $userId];
    }

    private function email(array $data): string
    {
        return is_string($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : '';
    }
}
