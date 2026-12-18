<?php

// CertTrack staff can review everything. Companies can review contractor documents,
// but not the certificates on people's own profiles (ids that start with P-).
class ReviewMiddleware
{
    public function before(): void
    {
        AuthService::startSession();
        $email = $_SESSION['staff_email'] ?? '';
        $hash = Flight::get('config')['review_staff'][$email] ?? null;
        $staff = $email && !isset($_SESSION['user_id']) && is_string($hash) && $hash !== ''
            && hash_equals(hash('sha256', $hash), $_SESSION['staff_version'] ?? '');
        Flight::set('staff', $staff);
        if (!$staff) {
            (new AuthMiddleware('company'))->before();
        }
    }

    /** The number of a profile certificate, or null if the id is a contractor document. */
    public static function profileCertificate(string $id): ?int
    {
        if (!preg_match('/^P-([0-9]+)$/D', $id, $match)) {
            return null;
        }
        if (!Flight::get('staff')) {
            Flight::jsonHalt(['error' => 'Only CertTrack staff can review profile certificates.'], 403);
        }
        return (int) $match[1];
    }
}
