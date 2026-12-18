<?php

class CertificateTypeDao extends BaseDao
{
    /** ['Hot Work Certificate' => 'safety', ...] */
    public function getCategories(): array
    {
        return $this->query('SELECT certificate_type, category FROM certificate_types ORDER BY certificate_type')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** ['Welder' => ['Hot Work Certificate', 'Site Safety Induction'], ...] */
    public function getRequirements(): array
    {
        return $this->query('SELECT role, certificate_type FROM role_requirements ORDER BY role, certificate_type')
            ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    }
}
