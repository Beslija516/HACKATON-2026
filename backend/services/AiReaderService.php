<?php

// Only reads the document. It never decides a status and never fills in a value it can't see.
class AiReaderService
{
    /** Returns one document in the shared data shape from Agents.md. */
    public function read(array $upload): array
    {
        throw new RuntimeException('AiReaderService::read is not built yet');
    }
}
