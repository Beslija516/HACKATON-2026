<?php

class WorkFieldDao extends BaseDao
{
    public function getAll(): array
    {
        return $this->query('SELECT work_field_id, name, keywords FROM work_fields ORDER BY name')->fetchAll();
    }
}
