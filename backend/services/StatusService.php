<?php

// Decides the status with plain rules, checked on the contractor's start date. No AI here.
class StatusService
{
    /** Returns contractor_id, status and reasons, in the shared data shape from Agents.md. */
    public function check(array $contractor, array $documents): array
    {
        throw new RuntimeException('StatusService::check is not built yet');
    }
}
