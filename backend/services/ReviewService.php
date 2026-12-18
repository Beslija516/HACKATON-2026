<?php

// A person types in what a document says, confirms what is unclear, or rejects the document.
class ReviewService
{
    private const FIELDS = ['document_type', 'holder_name', 'document_number', 'issue_date', 'expiry_date', 'verified_by'];

    /**
     * Adds to the earlier review of this document. $data can have:
     * - fields: {"holder_name": "Jonas Beker"}. "" means printed but left blank, null means not on this kind of document.
     * - confirm: ["verified_by"], fields that are fine as they are
     * - reject: the reason the document doesn't count
     * Returns the contractor with the new status, or null if there is no such upload.
     */
    public function review(string $uploadId, array $data): ?array
    {
        $dao = new UploadDao();
        $upload = $dao->getById($uploadId);
        if ($upload === null) {
            return null;
        }
        $dao->saveReview($uploadId, $this->decision($upload, $data));
        return (new ContractorService())->getById($upload['contractor_id']);
    }

    public function decision(array $upload, array $data): array
    {
        $fields = $data['fields'] ?? [];
        $confirm = $data['confirm'] ?? [];
        $reject = ProfileService::text($data['reject'] ?? null, 300, 'reason');
        if (!is_array($fields) || !is_array($confirm) || ($fields === [] && $confirm === [] && $reject === null)) {
            throw new InputException('Fill in or confirm a field, or give a reason to reject the document.');
        }
        if (array_diff(array_keys($fields), self::FIELDS) || array_filter($confirm, fn($f) => !in_array($f, self::FIELDS, true))) {
            throw new InputException('The fields are: ' . implode(', ', self::FIELDS) . '.');
        }

        $review = $upload['review'] ?? ['entered' => [], 'confirmed' => [], 'rejected' => null];
        foreach ($fields as $field => $value) {
            $review['entered'][$field] = $value === null ? null : $this->value($field, $value);
        }
        // Nobody has read this document yet, so a person has to say something about every field.
        if ($upload['reading'] === null && $reject === null) {
            $missing = array_diff(self::FIELDS, array_keys($review['entered']));
            if ($missing) {
                throw new InputException('This document has not been read yet. Also fill in: ' . implode(', ', $missing) . '.');
            }
        }
        foreach ($confirm as $field) {
            $value = array_key_exists($field, $review['entered'])
                ? $review['entered'][$field] : ($upload['reading'][$field]['value'] ?? null);
            if ($value === null || trim($value) === '') {
                throw new InputException('Enter the visible value before confirming a field.');
            }
        }
        // A new value has to be confirmed again.
        $kept = array_diff($review['confirmed'], array_keys($fields));
        $review['confirmed'] = array_values(array_unique([...$kept, ...$confirm]));
        $review['rejected'] = $reject;

        return $review;
    }

    /** Forgets everything the reviewers decided about this document. */
    public function undo(string $uploadId): ?array
    {
        $dao = new UploadDao();
        $upload = $dao->getById($uploadId);
        if ($upload === null) {
            return null;
        }
        $dao->deleteReview($uploadId);
        return (new ContractorService())->getById($upload['contractor_id']);
    }

    /** Puts the reviewer's values into the reading. What the AI read is kept in review.ai_values. */
    public function apply(array $upload): array
    {
        $review = $upload['review'];
        if ($review === null || ($upload['reading'] === null && $review['entered'] === [])) {
            return $upload;
        }
        $reading = $upload['reading'] ?? array_fill_keys(self::FIELDS, ['value' => null, 'evidence' => null]) + ['unclear' => []];
        $settled = [...array_keys($review['entered']), ...$review['confirmed']];
        $reading['unclear'] = array_values(array_filter($reading['unclear'], fn($item) => !in_array($item['field'], $settled, true)));

        $upload['review']['ai_values'] = [];
        foreach ($review['entered'] as $field => $value) {
            if ($upload['reading'] !== null) {
                $upload['review']['ai_values'][$field] = $reading[$field]['value'] ?? null;
            }
            $blank = $value === '';
            $reading[$field] = ['value' => $blank ? null : $value, 'evidence' => $value === null ? null : 'Entered by a reviewer'];
            if ($blank && !in_array($field, $review['confirmed'], true)) {
                $reading['unclear'][] = ['field' => $field, 'reason' => 'It is printed on the document but left blank.'];
            }
        }
        $upload['reading'] = $reading;
        return $upload;
    }

    private function value(string $field, mixed $value): string
    {
        $label = str_replace('_', ' ', $field);
        $value = ProfileService::text($value, 200, $label) ?? '';
        if ($value !== '' && in_array($field, ['issue_date', 'expiry_date'], true)) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                throw new InputException("The $label must be a real date, like 2026-12-18.");
            }
        }
        return $value;
    }
}
