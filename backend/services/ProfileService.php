<?php

class ProfileService
{
    public const WORK_STATUSES = ['available', 'open_to_offers', 'unavailable'];
    public const WORK_MODES = ['remote', 'on_site', 'both'];
    private const MAX_WORK_FIELDS = 3;

    private UserDao $users;
    private UserCertificateDao $certificates;

    public function __construct()
    {
        $this->users = new UserDao();
        $this->certificates = new UserCertificateDao();
    }

    /** What the owner sees: also their email, hidden certificates and every badge they can choose. */
    public function getOwn(int $userId): array
    {
        return $this->build($this->users->getById($userId), true);
    }

    /** What others see. Null if there is no such user. */
    public function getPublic(int $userId): ?array
    {
        $user = $this->users->getById($userId);
        return $user === null ? null : $this->build($user, false);
    }

    /** What the user still has to fill in before they can see anything besides their own profile. */
    public function missing(array $user): array
    {
        $missing = $user['city'] === null ? ['city'] : [];
        return $this->users->getWorkFields($user['user_id']) ? $missing : [...$missing, 'work_fields'];
    }

    /** Everyone who can be found on Discover, as others see them. */
    public function getPeople(): array
    {
        return array_map(fn($user) => $this->build($user, false), $this->users->getPeople());
    }

    /** The image of someone else's certificate, or null if they don't share it. */
    public function getSharedFile(int $userId, int $certificateId): ?string
    {
        $certificate = $this->certificates->getOwn($userId, $certificateId);
        return $certificate !== null && $certificate['shared'] && !$certificate['hidden'] ? $certificate['file'] : null;
    }

    /** Changes only what is in $data: name, bio, work_status, city, work_mode */
    public function update(int $userId, array $data): void
    {
        $changes = [];
        foreach (['name' => 100, 'bio' => 500, 'city' => 100] as $key => $max) {
            if (array_key_exists($key, $data)) {
                $changes[$key] = self::text($data[$key], $max, $key);
            }
        }
        if (array_key_exists('name', $changes) && $changes['name'] === null) {
            throw new InputException('The name cannot be empty.');
        }
        if (array_key_exists('work_status', $data)) {
            $changes['work_status'] = $this->oneOf($data['work_status'], self::WORK_STATUSES, 'work status');
        }
        if (array_key_exists('work_mode', $data)) {
            $mode = $data['work_mode'];
            $changes['work_mode'] = $mode === null || $mode === '' ? null : $this->oneOf($mode, self::WORK_MODES, 'work mode');
        }
        if ($changes === []) {
            throw new InputException('There is nothing to change.');
        }
        $this->users->update($userId, $changes);
    }

    /** $fields is a list of ['work_field_id' => 26, 'years' => 5]. It replaces the old list. */
    public function setWorkFields(int $userId, mixed $fields): void
    {
        if (!is_array($fields) || count($fields) > self::MAX_WORK_FIELDS) {
            throw new InputException('Choose at most ' . self::MAX_WORK_FIELDS . ' fields of work.');
        }
        $chosen = [];
        foreach ($fields as $field) {
            $years = filter_var($field['years'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 70]]);
            if ($years === false) {
                throw new InputException('Years must be a whole number from 0 to 70.');
            }
            $chosen[$this->workFieldId($field['work_field_id'] ?? null)] = $years;
        }
        $this->users->setWorkFields($userId, $chosen);
    }

    public function setPhoto(array $user, ?array $image): void
    {
        $images = new ImageService();
        $file = $images->save($image);
        $this->users->update($user['user_id'], ['photo' => $file]);
        $images->delete($user['photo']);
    }

    public function removePhoto(array $user): void
    {
        $this->users->update($user['user_id'], ['photo' => null]);
        (new ImageService())->delete($user['photo']);
    }

    public function addCertificate(int $userId, array $data, ?array $image): void
    {
        $title = self::text($data['title'] ?? null, 150, 'title');
        if ($title === null) {
            throw new InputException('Enter the certificate title.');
        }
        $fieldId = $this->workFieldId($data['work_field_id'] ?? null);
        $standardId = null;
        if (($data['standard_id'] ?? '') !== '') {
            $standardId = $this->idFrom($data['standard_id'], array_column($this->certificates->getStandards(), 'standard_id'), 'standard');
        }
        if (($data['allow_review'] ?? null) !== 'yes') {
            throw new InputException('Consent is required to check this certificate.');
        }
        $id = $this->certificates->insert($userId, $title, $fieldId, $standardId, (new ImageService())->save($image));
        (new ProfileReviewService())->read($id);
    }

    /** False if it isn't this user's certificate. */
    public function changeCertificate(int $userId, int $id, array $data): bool
    {
        $changes = array_intersect_key($data, ['hidden' => 1, 'shared' => 1]);
        if ($changes === [] || array_filter($changes, fn($value) => !is_bool($value))) {
            throw new InputException('hidden and shared must be true or false.');
        }
        if ($this->certificates->getOwn($userId, $id) === null) {
            return false;
        }
        if (isset($changes['hidden'])) {
            $this->certificates->setHidden($id, $changes['hidden']);
        }
        if (isset($changes['shared'])) {
            $this->certificates->setShared($id, $changes['shared']);
        }
        return true;
    }

    /** False if it isn't this user's certificate. */
    public function removeCertificate(int $userId, int $id): bool
    {
        $certificate = $this->certificates->getOwn($userId, $id);
        if ($certificate === null) {
            return false;
        }
        $this->certificates->delete($id);
        (new ImageService())->delete($certificate['file']);
        return true;
    }

    /** $badges is a list like ['years_on_app', 'certificate:5'], in the order to show them. */
    public function setBadges(int $userId, mixed $badges): void
    {
        $available = array_column($this->getOwn($userId)['available_badges'], 'badge');
        if (!is_array($badges) || array_filter($badges, fn($badge) => !in_array($badge, $available, true))) {
            throw new InputException('Choose badges from your available badges.');
        }
        $this->users->setBadges($userId, array_values(array_unique($badges)));
    }

    /** Tidied text, or null if it is empty. */
    public static function text(mixed $value, int $max, string $label): ?string
    {
        if ($value !== null && !is_string($value)) {
            throw new InputException("The $label must be text.");
        }
        $value = trim($value ?? '');
        if (mb_strlen($value) > $max) {
            throw new InputException("The $label can have at most $max characters.");
        }
        return $value === '' ? null : $value;
    }

    private function build(array $user, bool $own): array
    {
        $id = $user['user_id'];
        $workFields = $this->users->getWorkFields($id);
        $certificates = $this->certificates->getByUser($id);
        $checks = null;
        foreach ($certificates as $index => $certificate) {
            if (!isset($certificate['review_data'])) continue;
            $checks ??= new ProfileReviewService();
            $state = $checks->currentCheck($certificate + ['full_name' => $user['name']]);
            $certificates[$index]['checked'] = $state['checked'];
            $certificates[$index]['pending_review'] = (bool) $state['reasons'];
        }
        $available = (new BadgeService())->available($user, $workFields, $certificates, Flight::get('config')['today']);

        // A chosen badge disappears by itself when its certificate is hidden or removed.
        $byId = array_column($available, null, 'badge');
        $shown = array_values(array_filter(array_map(fn($badge) => $byId[$badge] ?? null, $this->users->getBadges($id))));

        $profile = [
            'user_id' => $id,
            'account_type' => $user['account_type'],
            'name' => $user['name'],
            'bio' => $user['bio'],
            'photo_url' => $user['photo'] === null ? null : ($own ? 'api/profile' : "api/users/$id") . '/photo?v=' . substr($user['photo'], 0, 8),
            'work_status' => $user['work_status'],
            'city' => $user['city'],
            'work_mode' => $user['work_mode'],
            'demo' => (bool) $user['demo'],
            'joined' => substr($user['created_at'], 0, 10),
            'work_fields' => $workFields,
            'badges' => $shown,
            'certificates' => [],
        ];
        foreach ($certificates as $certificate) {
            if ($own || !$certificate['hidden']) {
                $profile['certificates'][] = [
                    'certificate_id' => $certificate['certificate_id'],
                    'title' => $certificate['title'],
                    'work_field_id' => $certificate['work_field_id'],
                    'work_field' => $certificate['work_field'],
                    'standard' => $certificate['standard'],
                    'checked' => (bool) $certificate['checked'],
                    'shared' => (bool) $certificate['shared'],
                    'image_url' => match (true) {
                        $own => "api/profile/certificates/{$certificate['certificate_id']}/image",
                        (bool) $certificate['shared'] => "api/users/$id/certificates/{$certificate['certificate_id']}/image",
                        default => null,
                    },
                ] + ($own ? ['hidden' => (bool) $certificate['hidden'], 'pending_review' => $certificate['pending_review'] ?? false] : []);
            }
        }
        return $own ? $profile + ['email' => $user['email'], 'available_badges' => $available, 'missing' => $this->missing($user)] : $profile;
    }

    private function workFieldId(mixed $id): int
    {
        return $this->idFrom($id, array_column((new WorkFieldDao())->getAll(), 'work_field_id'), 'field of work');
    }

    private function idFrom(mixed $id, array $allowed, string $label): int
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || !in_array($id, $allowed, true)) {
            throw new InputException("Choose a $label from the list.");
        }
        return $id;
    }

    private function oneOf(mixed $value, array $allowed, string $label): string
    {
        if (!in_array($value, $allowed, true)) {
            throw new InputException("Choose a $label: " . implode(', ', $allowed) . '.');
        }
        return $value;
    }
}
