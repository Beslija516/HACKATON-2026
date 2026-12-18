<?php

// Only reads the document. It never decides a status and never fills in a value it can't see.
//
// How it avoids guessing:
// 1. The model only copies text exactly as printed. It never converts or completes a date.
// 2. Plain code turns printed dates into YYYY-MM-DD. A date it can't parse with certainty is unclear.
// 3. Every value must appear inside its evidence, or it is unclear.
// 4. The image is read twice at the same time. If the two readings disagree on a field, it is unclear.
// 5. A blurry, cropped or tiny scan makes every field unclear, so the document goes to a person.
// Anything in `unclear` sends the contractor to "Needs a look" and the document to the review queue.
class AiReaderService
{
    private const FIELDS = ['document_type', 'holder_name', 'document_number', 'issue_date', 'expiry_date', 'verified_by'];
    private const DATE_FIELDS = ['issue_date', 'expiry_date'];
    private const DEFAULT_MODEL = 'claude-sonnet-5-5';
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const READS = 2;           // independent readings compared with each other
    private const MIN_SIDE_PX = 500;   // smaller images are too low quality to trust
    private const TIMEOUT_S = 60;

    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'aug' => 8, 'sep' => 9, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];

    /** Returns one document in the shared data shape from Agents.md. Throws if the model can't be reached. */
    public function read(array $upload): array
    {
        $config = Flight::get('config');
        $path = $config['uploads_dir'] . '/' . $upload['file'];
        if (!is_file($path)) {
            throw new RuntimeException("Image not found for {$upload['upload_id']}");
        }
        $mime = mime_content_type($path);
        $readings = $this->ask(base64_encode(file_get_contents($path)), $mime, $config);
        return $this->build($upload, $readings, $this->sizeProblem($path));
    }

    /**
     * Turns the model's raw readings into the shared data shape. Public so it can be tested without the API.
     * @param array $readings one or more tool inputs from the model
     */
    public function build(array $upload, array $readings, ?string $sizeProblem = null): array
    {
        $result = [
            'upload_id' => $upload['upload_id'],
            'contractor_id' => $upload['contractor_id'],
            'declared_type' => $upload['declared_type'],
        ];
        $unclear = [];

        $parsed = array_map(fn($r) => $this->parseReading($r), $readings);
        $first = $parsed[0];

        foreach (self::FIELDS as $field) {
            $f = $first['fields'][$field];
            $result[$field] = ['value' => $f['value'], 'evidence' => $f['evidence']];
            if ($f['unclear'] !== null) {
                $unclear[$field] = $f['unclear'];
                continue;
            }
            // Compare with the other readings. Any difference means we can't be sure.
            foreach (array_slice($parsed, 1) as $other) {
                $o = $other['fields'][$field];
                if ($o['unclear'] !== null) {
                    $unclear[$field] = 'A second reading was not sure: ' . $o['unclear'];
                    break;
                }
                if ($this->key($o['value']) !== $this->key($f['value'])) {
                    $unclear[$field] = 'Two readings of the scan disagree: "' . ($f['value'] ?? 'nothing') . '" and "' . ($o['value'] ?? 'nothing') . '".';
                    break;
                }
            }
        }

        // A poor scan: nothing on it is trusted until a person has looked.
        $quality = array_filter([$sizeProblem, ...array_map(fn($p) => $p['quality_problem'], $parsed)]);
        if ($quality) {
            $why = 'Poor quality scan (' . implode('; ', array_unique($quality)) . '). A person must check it.';
            foreach (self::FIELDS as $field) {
                $notOnDocument = $result[$field]['value'] === null && $result[$field]['evidence'] === null && !isset($unclear[$field]);
                if (!$notOnDocument) {
                    $unclear[$field] = isset($unclear[$field]) ? $unclear[$field] . ' ' . $why : $why;
                }
            }
            if (!isset($unclear['document_type'])) {
                $unclear['document_type'] = $why;
            }
        }

        $result['unclear'] = [];
        foreach (self::FIELDS as $field) {
            if (isset($unclear[$field])) {
                // Not read with certainty, so no value. What was seen stays in evidence for the reviewer.
                $result[$field]['value'] = null;
                $result['unclear'][] = ['field' => $field, 'reason' => $unclear[$field]];
            }
        }
        return $result;
    }

    /** Checks one model reading field by field. Returns value, evidence and why it is unclear (or null). */
    private function parseReading(array $raw): array
    {
        $out = ['fields' => [], 'quality_problem' => null];
        $quality = $raw['image_quality'] ?? null;
        if (!is_array($quality) || ($quality['status'] ?? '') !== 'good') {
            $problems = is_array($quality['problems'] ?? null) ? implode(', ', array_filter($quality['problems'], 'is_string')) : '';
            $out['quality_problem'] = $problems !== '' ? $problems : 'the reader could not confirm the scan is clear';
        }

        foreach (self::FIELDS as $field) {
            $f = is_array($raw[$field] ?? null) ? $raw[$field] : [];
            $status = $f['status'] ?? null;
            $text = $this->clean($f['text'] ?? null);
            $evidence = $this->clean($f['evidence'] ?? null);
            $reason = $this->clean($f['reason'] ?? null);
            $entry = ['value' => null, 'evidence' => $evidence, 'unclear' => null];

            if ($status === 'not_on_document') {
                $entry['evidence'] = null;
            } elseif ($status === 'blank') {
                $entry['unclear'] = 'It is printed on the document but left blank.';
            } elseif ($status === 'unclear') {
                $entry['value'] = $text;
                $entry['unclear'] = 'Could not be read with certainty' . ($reason ? ": $reason" : '.');
            } elseif ($status === 'clear' && $text !== null) {
                if ($evidence === null || !str_contains($this->key($evidence), $this->key($text))) {
                    $entry['value'] = $text;
                    $entry['unclear'] = 'The value read does not match the text seen on the document.';
                } elseif (in_array($field, self::DATE_FIELDS, true)) {
                    [$date, $problem] = $this->parseDate($text);
                    $entry['value'] = $date;
                    if ($problem !== null) {
                        $entry['value'] = null;
                        $entry['unclear'] = "The printed date \"$text\" $problem";
                    }
                } else {
                    $entry['value'] = $text;
                }
            } else {
                $entry['unclear'] = 'The reader gave no usable answer for this field.';
            }
            $out['fields'][$field] = $entry;
        }
        return $out;
    }

    /**
     * Turns a printed date into YYYY-MM-DD with plain rules. Never guesses.
     * @return array{0: ?string, 1: ?string} the date, or null and the reason it can't be used
     */
    public function parseDate(string $text): array
    {
        $t = strtolower(trim(preg_replace('/\s+/', ' ', $text)));
        $t = preg_replace('/(\d)(st|nd|rd|th)\b/', '$1', $t);
        $day = $month = $year = null;

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $t, $m)) {                         // 2026-01-19
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[ .\-\/]?([a-z]{3,9})\.?[ .\-\/,]*(\d{4})$/', $t, $m)) { // 19 Jan 2026
            [$day, $month, $year] = [(int) $m[1], $this->month($m[2]), (int) $m[3]];
        } elseif (preg_match('/^([a-z]{3,9})\.? (\d{1,2}),? (\d{4})$/', $t, $m)) {              // Jan 19, 2026
            [$day, $month, $year] = [(int) $m[2], $this->month($m[1]), (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})\.?$/', $t, $m)) {                  // 19.01.2026, day first in Europe
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $t, $m)) {            // 19/01/2026 or 01/19/2026
            [$a, $b, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($a <= 12 && $b <= 12 && $a !== $b) {
                return [null, 'could be day/month or month/day, so it is ambiguous.'];
            }
            [$day, $month] = $a > 12 ? [$a, $b] : [$b, $a];
        } else {
            return [null, 'is not in a date format we can read with certainty.'];
        }

        if ($month === null) {
            return [null, 'has a month name we do not recognise.'];
        }
        if ($year < 1950 || $year > 2100 || !checkdate($month, $day, $year)) {
            return [null, 'is not a real date.'];
        }
        return [sprintf('%04d-%02d-%02d', $year, $month, $day), null];
    }

    private function month(string $name): ?int
    {
        $name = rtrim($name, '.');
        if (isset(self::MONTHS[$name])) {
            return self::MONTHS[$name];
        }
        for ($n = 1; $n <= 12; $n++) {
            if (strtolower(date('F', mktime(0, 0, 0, $n, 1))) === $name) {
                return $n;
            }
        }
        return null;
    }

    private function sizeProblem(string $path): ?string
    {
        $size = @getimagesize($path);
        if ($size === false) {
            return 'the image could not be opened';
        }
        return min($size[0], $size[1]) < self::MIN_SIDE_PX ? "the image is only {$size[0]}x{$size[1]} pixels" : null;
    }

    /** Sends the image to the model READS times in parallel. Returns each reading's tool input. */
    private function ask(string $base64, string $mime, array $config): array
    {
        $key = $config['ai_api_key'] ?? '';
        if ($key === '') {
            throw new RuntimeException('AI_API_KEY is not set in backend/.env');
        }
        $body = [
            'model' => ($config['ai_model'] ?? '') ?: self::DEFAULT_MODEL,
            'max_tokens' => 1500,
            'temperature' => 0,
            'system' => self::PROMPT,
            'tools' => [self::tool()],
            'tool_choice' => ['type' => 'tool', 'name' => 'record_reading'],
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $base64]],
                    ['type' => 'text', 'text' => 'Read this document. Known certificate types: '
                        . implode('; ', array_keys((new CertificateTypeDao())->getCategories()))
                        . '. Copy only what is printed.'],
                ],
            ]],
        ];

        $responses = $this->post($body, $key);
        if ($this->rejectsTemperature($responses)) {
            unset($body['temperature']);
            $responses = $this->post($body, $key);
        }

        $readings = [];
        foreach ($responses as [$status, $text]) {
            $json = json_decode($text, true);
            if ($status !== 200 || !is_array($json)) {
                throw new RuntimeException("AI request failed ($status): " . substr($text, 0, 300));
            }
            foreach ($json['content'] ?? [] as $block) {
                if (($block['type'] ?? '') === 'tool_use' && ($block['name'] ?? '') === 'record_reading') {
                    $readings[] = $block['input'];
                }
            }
        }
        if (count($readings) !== self::READS) {
            throw new RuntimeException('The AI did not return a reading.');
        }
        return $readings;
    }

    /** @return array list of [http status, response body] */
    private function post(array $body, string $key): array
    {
        $multi = curl_multi_init();
        $handles = [];
        $payload = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        for ($i = 0; $i < self::READS; $i++) {
            $h = curl_init(self::API_URL);
            curl_setopt_array($h, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => self::TIMEOUT_S,
                CURLOPT_HTTPHEADER => [
                    'content-type: application/json',
                    'x-api-key: ' . $key,
                    'anthropic-version: 2023-06-01',
                ],
            ]);
            curl_multi_add_handle($multi, $h);
            $handles[] = $h;
        }
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running) {
                curl_multi_select($multi);
            }
        } while ($running && $status === CURLM_OK);

        $out = [];
        foreach ($handles as $h) {
            $error = curl_error($h);
            $text = curl_multi_getcontent($h);
            $out[] = [(int) curl_getinfo($h, CURLINFO_HTTP_CODE), $error !== '' ? $error : (string) $text];
            curl_multi_remove_handle($multi, $h);
            curl_close($h);
        }
        curl_multi_close($multi);
        return $out;
    }

    private function rejectsTemperature(array $responses): bool
    {
        foreach ($responses as [$status, $text]) {
            if ($status === 400 && str_contains($text, 'temperature')) {
                return true;
            }
        }
        return false;
    }

    private function clean(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim(preg_replace('/\s+/u', ' ', $value));
        return $value === '' ? null : $value;
    }

    /** For comparing text: ignores capitals and spacing, nothing else. */
    private function key(?string $value): string
    {
        return $value === null ? '' : mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));
    }

    private static function tool(): array
    {
        $field = fn(string $what) => [
            'type' => 'object',
            'description' => $what,
            'properties' => [
                'status' => ['type' => 'string', 'enum' => ['clear', 'unclear', 'blank', 'not_on_document']],
                'text' => ['type' => ['string', 'null'], 'description' => 'The value exactly as printed, character for character. Never reformat, translate, correct or complete it. Null if blank or not on the document.'],
                'evidence' => ['type' => ['string', 'null'], 'description' => 'The label and the value exactly as printed, e.g. "Date of issue 19 Jan 2026". Null if not on the document.'],
                'reason' => ['type' => ['string', 'null'], 'description' => 'Why it is unclear: blurry, cropped, covered, glare, smudged, handwriting, two possible readings...'],
            ],
            'required' => ['status', 'text', 'evidence', 'reason'],
        ];
        return [
            'name' => 'record_reading',
            'description' => 'Record exactly what is printed on the document.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'image_quality' => [
                        'type' => 'object',
                        'properties' => [
                            'status' => ['type' => 'string', 'enum' => ['good', 'poor']],
                            'problems' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'e.g. "blurry", "cropped: bottom edge cut off", "glare over dates", "not a certificate"'],
                        ],
                        'required' => ['status', 'problems'],
                    ],
                    'document_type' => $field('The certificate or licence type. On a training certificate this is the course name (e.g. "Site Safety Induction"), not "Certificate of Completion". On a card it is the card title.'),
                    'holder_name' => $field('The holder\'s name.'),
                    'document_number' => $field('Certificate no. / Licence no. / Card no.'),
                    'issue_date' => $field('Date of issue / Issued.'),
                    'expiry_date' => $field('Valid until / Expiry / Expires.'),
                    'verified_by' => $field('The printed name under the "Verified by" (second signature) line. "blank" if the line is there but has no name or signature. "not_on_document" if there is no such line.'),
                ],
                'required' => ['image_quality', ...self::FIELDS],
            ],
        ];
    }

    private const PROMPT = <<<'TXT'
You read photos and scans of work certificates, permits and licences for a compliance check.
You are a careful transcriber, not a judge. You never decide if a document is valid.

Rules:
- Copy each value exactly as printed, character for character, including spelling mistakes in names. Never correct, translate, reformat or complete anything.
- Dates: copy the printed text as it is (e.g. "19 Jan 2026"). Never convert it and never work one out from other dates.
- "clear" only if you can read every character with certainty. If any character could be something else, or the text is blurred, cut off, covered, smudged or handwritten and hard to read, use "unclear" and say why.
- "blank" if the label is printed but the space next to it is empty.
- "not_on_document" if this kind of document has no such field (licence cards have no "Verified by" line).
- Never fill a field from the known type list, from the file name, or from what is usual. Only what you can see.
- image_quality is "poor" if the scan is blurry, cropped, too dark, has glare over text, is rotated so text is hard to read, or is not a certificate at all.
- If two certificate types appear, use the main title or course name and mark document_type "unclear" if you are not sure which.
TXT;
}
