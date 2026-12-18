<?php

class ContractorDao extends BaseDao
{
    public function getAll(): array
    {
        return $this->query('SELECT * FROM contractors ORDER BY contractor_id')->fetchAll();
    }

    public function getById(string $id): ?array
    {
        return $this->query('SELECT * FROM contractors WHERE contractor_id = ?', [$id])->fetch() ?: null;
    }
}
