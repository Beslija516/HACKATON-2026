<?php

class ContractorDao extends BaseDao
{
    public function getAll(): array
    {
        return $this->query('SELECT * FROM contractors ORDER BY contractor_id')->fetchAll();
    }
}
