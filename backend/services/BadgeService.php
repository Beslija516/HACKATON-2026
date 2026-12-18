<?php

// Works out which badges a user can show. verified is true only for what the app knows itself or has checked.
class BadgeService
{
    private const WORK_MODES = ['remote' => 'Remote', 'on_site' => 'On site', 'both' => 'Remote or on site'];

    public function available(array $user, array $workFields, array $certificates, string $today): array
    {
        $badges = [];
        foreach ($workFields as $field) {
            $badges[] = $this->badge(
                "years_in_field:{$field['work_field_id']}", 'years_in_field',
                $this->years($field['years']) . " in {$field['name']}", false
            );
        }

        $joined = new DateTimeImmutable(substr($user['created_at'], 0, 10));
        $now = new DateTimeImmutable($today);
        $years = $joined > $now ? 0 : $joined->diff($now)->y;
        $badges[] = $this->badge(
            'years_on_app', 'years_on_app',
            $years === 0 ? 'New on CertTrack' : $this->years($years) . ' on CertTrack', true
        ) + ['level' => max(array_filter([0, 1, 3, 5, 10], fn($level) => $level <= $years))];

        if ($user['city'] !== null) {
            $badges[] = $this->badge('city', 'location', $user['city'], false);
        }
        if ($user['work_mode'] !== null) {
            $badges[] = $this->badge('work_mode', 'location', self::WORK_MODES[$user['work_mode']], false);
        }
        foreach ($certificates as $certificate) {
            if ($certificate['standard'] !== null && !$certificate['hidden']) {
                $badges[] = $this->badge(
                    "certificate:{$certificate['certificate_id']}", 'certificate',
                    $certificate['standard'], (bool) $certificate['checked']
                );
            }
        }
        return $badges;
    }

    private function badge(string $id, string $kind, string $label, bool $verified): array
    {
        return ['badge' => $id, 'kind' => $kind, 'label' => $label, 'verified' => $verified];
    }

    private function years(int $years): string
    {
        return match (true) {
            $years === 0 => 'Less than 1 year',
            $years === 1 => '1 year',
            default => "$years years",
        };
    }
}
