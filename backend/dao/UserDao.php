<?php

class UserDao extends BaseDao
{
    public function getById(int $id): ?array
    {
        return $this->query('SELECT * FROM users WHERE user_id = ?', [$id])->fetch() ?: null;
    }

    public function getByEmail(string $email): ?array
    {
        return $this->query('SELECT * FROM users WHERE email = ?', [$email])->fetch() ?: null;
    }

    public function insert(string $email, string $passwordHash, string $accountType, string $name): int
    {
        $this->query(
            'INSERT INTO users (email, password_hash, account_type, name, terms_accepted_at) VALUES (?, ?, ?, ?, NOW())',
            [$email, $passwordHash, $accountType, $name]
        );
        return (int) $this->db()->lastInsertId();
    }

    /** $changes is column => value. The columns come from our code, never from the request. */
    public function update(int $id, array $changes): void
    {
        $set = implode(', ', array_map(fn($column) => "$column = ?", array_keys($changes)));
        $this->query("UPDATE users SET $set WHERE user_id = ?", [...array_values($changes), $id]);
    }

    /** People with a finished profile who can be hired, so no companies. */
    public function getPeople(): array
    {
        return $this->query(
            "SELECT * FROM users u WHERE account_type <> 'company' AND city IS NOT NULL
             AND EXISTS (SELECT 1 FROM user_work_fields f WHERE f.user_id = u.user_id) ORDER BY name"
        )->fetchAll();
    }

    public function getWorkFields(int $id): array
    {
        return $this->query(
            'SELECT f.work_field_id, f.name, u.years FROM user_work_fields u
             JOIN work_fields f ON f.work_field_id = u.work_field_id WHERE u.user_id = ? ORDER BY f.name',
            [$id]
        )->fetchAll();
    }

    /** $fields is work_field_id => years */
    public function setWorkFields(int $id, array $fields): void
    {
        $this->db()->beginTransaction();
        $this->query('DELETE FROM user_work_fields WHERE user_id = ?', [$id]);
        foreach ($fields as $fieldId => $years) {
            $this->query('INSERT INTO user_work_fields (user_id, work_field_id, years) VALUES (?, ?, ?)', [$id, $fieldId, $years]);
        }
        $this->db()->commit();
    }

    public function getBadges(int $id): array
    {
        return $this->query('SELECT badge FROM user_badges WHERE user_id = ? ORDER BY position', [$id])->fetchAll(PDO::FETCH_COLUMN);
    }

    public function setBadges(int $id, array $badges): void
    {
        $this->db()->beginTransaction();
        $this->query('DELETE FROM user_badges WHERE user_id = ?', [$id]);
        foreach ($badges as $position => $badge) {
            $this->query('INSERT INTO user_badges (user_id, badge, position) VALUES (?, ?, ?)', [$id, $badge, $position]);
        }
        $this->db()->commit();
    }
}
