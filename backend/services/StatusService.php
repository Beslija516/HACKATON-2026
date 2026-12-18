<?php

// Decides the status with plain rules, checked on the contractor's start date. No AI here.
class StatusService
{
    private const LABELS = [
        'document_type' => 'Document type',
        'holder_name' => 'Holder name',
        'document_number' => 'Document number',
        'issue_date' => 'Issue date',
        'expiry_date' => 'Expiry date',
        'verified_by' => 'Verified by',
    ];

    /**
     * @param array $categories   certificate type => 'safety' or 'licence'
     * @param array $requirements role => list of certificate types
     */
    public function __construct(private array $categories, private array $requirements, private string $today)
    {
    }

    /**
     * Returns contractor_id, status and reasons, in the shared data shape from README.md.
     * Each document is an upload with a 'reading', which is null if it has not been read,
     * and a 'review', which is null if nobody has reviewed it.
     */
    public function check(array $contractor, array $documents): array
    {
        $required = $this->requirements[$contractor['role'] ?? ''] ?? null;
        $blocked = [];
        $unclear = [];
        $notes = [];

        if ($required === null) {
            $unclear[] = $this->reason(
                empty($contractor['role'])
                    ? 'No role is set, so we cannot tell which certificates are needed.'
                    : "The role \"{$contractor['role']}\" has no certificate list, so we cannot tell what is needed.",
                null, null, 'role'
            );
        }
        if (empty($contractor['start_date'])) {
            $unclear[] = $this->reason('No start date is set, so validity cannot be checked.', null, null, 'start_date');
        }

        // Group the documents by what they say they are. If that can't be read, use the type the uploader picked.
        $byType = [];
        foreach ($documents as $document) {
            $printed = $this->trusted($document['reading'], 'document_type');
            if (isset($document['review']['rejected'])) {
                $notes[] = $this->reason(
                    "{$document['upload_id']} was rejected by a reviewer: {$document['review']['rejected']}",
                    $printed === null ? $document['declared_type'] : $this->knownType($printed), $document['upload_id'], null
                );
                continue;
            }
            $type = $printed === null ? $document['declared_type'] : $this->knownType($printed);
            $byType[$type][] = $this->checkDocument($contractor, $document, $type);

            if ($printed !== null && $type !== $document['declared_type']) {
                $notes[] = $this->reason(
                    "Uploaded as {$document['declared_type']}, but the document says \"$printed\".",
                    $document['declared_type'], $document['upload_id'], 'document_type'
                );
            }
        }

        if ($required === null) {
            // We don't know what is needed, so show every problem and let a person decide.
            foreach (array_merge(...array_values($byType)) as $result) {
                array_push($unclear, ...$result['blocked'], ...$result['unclear']);
            }
        } else {
            foreach ($required as $type) {
                $results = $byType[$type] ?? [];
                if ($results === []) {
                    $blocked[] = $this->reason("$type is missing.", $type, null, null);
                    continue;
                }
                // One clear, valid document is enough. Copies and older versions don't matter then.
                if (array_filter($results, fn($r) => !$r['blocked'] && !$r['unclear'])) {
                    continue;
                }
                // Blocked only if no document for this certificate could still turn out to be valid.
                $mayBeValid = array_filter($results, fn($r) => !$r['blocked']) !== [];
                foreach ($this->withoutCopies($results) as $result) {
                    if ($mayBeValid) {
                        array_push($unclear, ...$result['blocked'], ...$result['unclear']);
                    } else {
                        array_push($blocked, ...$result['blocked']);
                        array_push($unclear, ...$result['unclear']);
                    }
                }
            }
            // A document nobody can identify needs a person, even if the uploader picked a type that isn't required.
            foreach ($byType as $type => $results) {
                foreach ($results as $result) {
                    if (!$result['identified'] && !in_array($type, $required, true)) {
                        array_push($unclear, ...$result['unclear']);
                    }
                }
            }
        }

        return [
            'contractor_id' => $contractor['contractor_id'],
            'status' => $blocked ? 'blocked' : ($unclear ? 'needs_look' : 'ready'),
            'reasons' => [...$blocked, ...$unclear, ...$notes],
        ];
    }

    /** Profile checks do not decide eligibility for a job. */
    public function profileCheck(array $row, array $document): array
    {
        if (isset($document['review']['rejected'])) {
            return ['checked' => false, 'reasons' => []];
        }
        $reading = $document['reading'];
        $printed = $this->trusted($reading, 'document_type');
        $type = $printed === null ? $document['declared_type'] : $this->knownType($printed);
        $person = ['full_name' => $row['full_name'], 'start_date' => $this->today];
        $result = $this->checkDocument($person, $document, $type);
        $reasons = $result['unclear'];
        $known = isset($this->categories[$type]);
        $matches = $type === $this->knownType($row['title'])
            && ($row['standard'] === null || $type === $this->knownType($row['standard']));
        if ($printed !== null && (!$known || !$matches) &&
            !in_array('document_type', $document['review']['confirmed'] ?? [], true)) {
            $message = !$matches ? 'Printed type differs from the profile title or selected standard.'
                : 'No validity rule for this certificate type.';
            $reasons[] = $this->reason($message, $type, $document['upload_id'], 'document_type');
        }
        return ['checked' => $known && $matches && !$reasons && !$result['blocked'], 'reasons' => $reasons];
    }

    public function reviewReasons(array $contractor, array $document): array
    {
        if (isset($document['review']['rejected'])) {
            return [];
        }
        $printed = $this->trusted($document['reading'], 'document_type');
        $type = $printed === null ? $document['declared_type'] : $this->knownType($printed);
        return $this->checkDocument($contractor, $document, $type)['unclear'];
    }

    private function checkDocument(array $contractor, array $document, string $type): array
    {
        $reading = $document['reading'];
        $id = $document['upload_id'];
        $result = ['identified' => $this->trusted($reading, 'document_type') !== null, 'number' => null, 'blocked' => [], 'unclear' => []];
        if ($reading === null) {
            $result['unclear'][] = $this->reason('This document has not been read yet.', $type, $id, null);
            return $result;
        }
        $result['number'] = $this->trusted($reading, 'document_number');

        // What a person has confirmed isn't asked again. A date that can't be read or has passed still counts.
        $confirmed = $document['review']['confirmed'] ?? [];
        $flagged = [];
        $unclear = function (string $field, string $message) use (&$result, &$flagged, $type, $id) {
            $flagged[$field] = true;
            $result['unclear'][] = $this->reason($message, $type, $id, $field);
        };

        foreach ($reading['unclear'] as $item) {
            $unclear($item['field'], (self::LABELS[$item['field']] ?? $item['field']) . ': ' . $item['reason']);
        }
        $needed = ['document_type', 'holder_name'];
        $category = $this->categories[$type] ?? null;
        if ($category !== null) {
            $needed[] = $category === 'safety' ? 'issue_date' : 'expiry_date';
        }
        foreach ($needed as $field) {
            if (!isset($flagged[$field]) && $this->trusted($reading, $field) === null) {
                $unclear($field, self::LABELS[$field] . ' could not be read.');
            }
        }

        if ($category === 'safety' && !isset($flagged['verified_by']) && $this->trusted($reading, 'verified_by') === null) {
            $unclear('verified_by', 'The second signature, from a verifier, is missing.');
        }

        $name = $this->trusted($reading, 'holder_name');
        if ($name !== null && !in_array('holder_name', $confirmed, true) && $this->tidy($name) !== $this->tidy($contractor['full_name'])) {
            $unclear('holder_name', "The document says \"$name\", but the contractor is \"{$contractor['full_name']}\".");
        }

        $issued = $this->date($reading, 'issue_date');
        $printedExpiry = $this->date($reading, 'expiry_date');
        foreach (['issue_date' => $issued, 'expiry_date' => $printedExpiry] as $field => $date) {
            if ($date === null && $this->trusted($reading, $field) !== null) {
                $unclear($field, self::LABELS[$field] . ' is not a real date.');
            }
        }
        if ($issued !== null && $issued > $this->today && !in_array('issue_date', $confirmed, true)) {
            $unclear('issue_date', "The issue date $issued is in the future.");
        }

        $validUntil = null;
        $field = 'expiry_date';
        if ($category === 'safety' && $issued !== null) {
            $validUntil = $this->addYears($issued, 1);
            $oldRule = $this->addYears($issued, 2); // certificates printed before the rule changed say 24 months
            $field = 'issue_date';
            if ($printedExpiry !== null && !in_array($printedExpiry, [$validUntil, $oldRule], true) && !in_array('expiry_date', $confirmed, true)) {
                $unclear('expiry_date', "The document says valid until $printedExpiry, but 12 months from issue ($issued) is $validUntil.");
            }
        } elseif ($category === 'licence') {
            $validUntil = $printedExpiry;
        }
        $start = $contractor['start_date'];
        if ($validUntil !== null && $start && $start > $validUntil) {
            $result['blocked'][] = $this->reason("$type is valid until $validUntil" . ($category === 'safety' ? " (12 months from issue, $issued)" : '') . ", before the start date $start.", $type, $id, $field);
        }
        return $result;
    }

    /** The value, or null if it is missing or the AI wasn't certain of it. */
    private function trusted(?array $reading, string $field): ?string
    {
        if ($reading === null || in_array($field, array_column($reading['unclear'], 'field'), true)) {
            return null;
        }
        $value = $reading[$field]['value'] ?? null;
        return $value === null || trim($value) === '' ? null : trim($value);
    }

    private function date(array $reading, string $field): ?string
    {
        $value = $this->trusted($reading, $field);
        $date = $value === null ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    /** For 1 or 2 years. 29 February becomes 28 February, because neither later year is a leap year. */
    private function addYears(string $date, int $years): string
    {
        return ((int) substr($date, 0, 4) + $years) . (substr($date, 4) === '-02-29' ? '-02-28' : substr($date, 4));
    }

    /** Cards print the type in capitals, so capitals and spacing are ignored here. Nothing else is. */
    private function knownType(string $printed): string
    {
        foreach (array_keys($this->categories) as $type) {
            if (mb_strtolower($this->tidy($type)) === mb_strtolower($this->tidy($printed))) {
                return $type;
            }
        }
        return $printed;
    }

    private function tidy(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** The same certificate uploaded twice is listed once. */
    private function withoutCopies(array $results): array
    {
        $seen = [];
        return array_filter($results, function ($result) use (&$seen) {
            $key = $result['number'] === null ? null : $result['number'] . json_encode(array_map(
                fn($reason) => [$reason['field'], $reason['message']],
                [...$result['blocked'], ...$result['unclear']]
            ));
            if ($key !== null && isset($seen[$key])) {
                return false;
            }
            $seen[$key ?? ''] = true;
            return true;
        });
    }

    private function reason(string $message, ?string $type, ?string $uploadId, ?string $field): array
    {
        return ['message' => $message, 'certificate_type' => $type, 'upload_id' => $uploadId, 'field' => $field];
    }
}
