<?php

class ContractorService
{
    public function getAll(): array
    {
        return (new ContractorDao())->getAll();
    }
}
