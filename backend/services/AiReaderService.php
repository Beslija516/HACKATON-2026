<?php

// Only reads the document. It never decides a status and never fills in a value it can't see.
//
// It uses Tesseract, a free OCR engine with a neural network that runs on this computer. No API key.
// How it avoids guessing:
// 1. A value is taken only from the place next to its printed label ("Date of issue", "Holder"...).
// 2. Every word of a value must be read with at least MIN_CONFIDENCE, or the field is unclear.
// 3. Plain code turns printed dates into YYYY-MM-DD. A date it can't parse with certainty is unclear.
// 4. The image is read twice in two different ways. If the readings disagree on a field, it is unclear.
// 5. A blurry, cropped or tiny scan makes every field unclear, so the document goes to a person.
// Every unclear field has value null; what was seen stays in evidence for the reviewer.
class AiReaderService
{
    private const FIELDS = ['document_type', 'holder_name', 'document_number', 'issue_date', 'expiry_date', 'verified_by'];
    private const DATE_FIELDS = ['issue_date', 'expiry_date'];
    private const MIN_CONFIDENCE = 75;  // Tesseract's 0-100 confidence for each word of a value
    private const MIN_SIDE_PX = 500;    // smaller images are too low quality to trust
    private const MODES = [11, 3];      // two Tesseract page layouts, compared with each other

    // Printed labels. The value is to the right of the label, or below it.
    private const RIGHT_OF = [
        'holder_name' => '/^(holder|name|holder name)$/',
        'document_number' => '/^(certificate|licence|license|card|permit|cert\.?)\s*(no\.?|number|#)$/',
        'issue_date' => '/^(date of issue|issued|issue date|date issued|date awarded|issued on)$/',
        'expiry_date' => '/^(valid until|expiry|expires|expiry date|expiration date|valid to|renew by)$/',
    ];
    private const BELOW = [
        'holder_name' => '/^(this certifies that|awarded to|this is to certify that)$/',
        'verified_by' => '/(veri)?fied by$/',
    ];

    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'aug' => 8, 'sep' => 9, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];

    /** Returns one document in the shared data shape from Agents.md. Throws if Tesseract can't run. */
    public function read(array $upload): array
    {
        $path = Flight::get('config')['uploads_dir'] . '/' . $upload['file'];
        if (!is_file($path)) {
            throw new RuntimeException("Image not found for {$upload['upload_id']}");
        }
        $types = array_keys((new CertificateTypeDao())->getCategories());
        $readings = array_map(fn($mode) => $this->extract($this->ocr($path, $mode), $types), self::MODES);
        return $this->build($upload, $readings, $this->sizeProblem($path));
    }

    /**
     * Combines the readings into the shared data shape. Public so it can be tested without Tesseract.
     * @param array $readings each is ['fields' => [field => value, evidence, unclear], 'quality_problem' => ?string]
     */
    public function build(array $upload, array $readings, ?string $sizeProblem = null): array
    {
        $result = [
            'upload_id' => $upload['upload_id'],
            'contractor_id' => $upload['contractor_id'],
            'declared_type' => $upload['declared_type'],
        ];
        $unclear = [];
        $first = $readings[0];

        foreach (self::FIELDS as $field) {
            $f = $first['fields'][$field];
            $result[$field] = ['value' => $f['value'], 'evidence' => $f['evidence']];
            if ($f['unclear'] !== null) {
                $unclear[$field] = $f['unclear'];
                continue;
            }
            foreach (array_slice($readings, 1) as $other) {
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
        $quality = array_filter([$sizeProblem, ...array_map(fn($r) => $r['quality_problem'], $readings)]);
        if ($quality) {
            // On a poor scan we can't tell a missing field from one we failed to see, so every field needs a person.
            // The first field carries the full message for the admin; the rest stay short.
            foreach (self::FIELDS as $i => $field) {
                $why = $i === 0
                    ? 'The AI could not read this scan clearly (' . implode('; ', array_unique($quality)) . '). Please check the document manually.'
                    : 'Not trusted: poor quality scan.';
                $unclear[$field] = isset($unclear[$field]) && $i === 0 ? "$why {$unclear[$field]}" : $why;
            }
        }

        $result['unclear'] = [];
        foreach (self::FIELDS as $field) {
            if (isset($unclear[$field])) {
                $result[$field]['value'] = null;
                $result['unclear'][] = ['field' => $field, 'reason' => $unclear[$field]];
            }
        }
        return $result;
    }

    /**
     * Finds each field on the page from the OCR words. Public so it can be tested.
     * @param array $words each ['text', 'conf', 'left', 'top', 'width', 'height', 'line']
     */
    public function extract(array $words, array $knownTypes): array
    {
        $phrases = $this->phrases($words);
        $fields = array_fill_keys(self::FIELDS, ['value' => null, 'evidence' => null, 'unclear' => null]);

        foreach (self::RIGHT_OF as $field => $pattern) {
            foreach ($phrases as $label) {
                if (preg_match($pattern, $this->labelText($label))) {
                    $fields[$field] = $this->valueEntry($label, $this->rightOf($label, $phrases), $field);
                    break;
                }
            }
        }
        foreach (self::BELOW as $field => $pattern) {
            if ($fields[$field]['evidence'] !== null) {
                continue;
            }
            foreach ($phrases as $label) {
                if (preg_match($pattern, $this->labelText($label))) {
                    $fields[$field] = $this->valueEntry($label, $this->below($label, $phrases), $field);
                    break;
                }
            }
        }
        $fields['document_type'] = $this->documentType($phrases, $knownTypes);

        // Quality: a readable page has labels we know and confident words.
        $found = count(array_filter($fields, fn($f) => $f['evidence'] !== null));
        $confs = array_column($words, 'conf');
        sort($confs);
        $median = $confs ? $confs[intdiv(count($confs), 2)] : 0;
        $problem = null;
        if (count($words) < 8 || $found < 2) {
            $problem = 'the reader found almost no text it recognises: blurry, cropped or not a certificate';
        } elseif ($median < 70) {
            $problem = "the text is hard to read (median confidence $median%)";
        }
        return ['fields' => $fields, 'quality_problem' => $problem];
    }

    private function valueEntry(array $label, ?array $value, string $field): array
    {
        $labelText = $label['text'];
        if ($value === null) {
            return ['value' => null, 'evidence' => $labelText, 'unclear' => 'It is printed on the document but left blank, or the value could not be found next to it.'];
        }
        $evidence = "$labelText {$value['text']}";
        if ($value['min_conf'] < self::MIN_CONFIDENCE) {
            return ['value' => null, 'evidence' => $evidence, 'unclear' => "Could not be read with certainty (OCR confidence {$value['min_conf']}%)."];
        }
        if (in_array($field, self::DATE_FIELDS, true)) {
            [$date, $problem] = $this->parseDate($value['text']);
            return $problem === null
                ? ['value' => $date, 'evidence' => $evidence, 'unclear' => null]
                : ['value' => null, 'evidence' => $evidence, 'unclear' => "The printed date \"{$value['text']}\" $problem"];
        }
        if (!preg_match('/[A-Za-z0-9]{2,}/', $value['text'])) {
            return ['value' => null, 'evidence' => $evidence, 'unclear' => 'What is printed there does not look like a value.'];
        }
        return ['value' => $value['text'], 'evidence' => $evidence, 'unclear' => null];
    }

    /** The certificate type as printed. Known types first; otherwise the title that names a certificate or licence. */
    private function documentType(array $phrases, array $knownTypes): array
    {
        $hits = [];
        foreach ($phrases as $p) {
            foreach ($knownTypes as $type) {
                if (str_contains($this->key($p['text']), $this->key($type))) {
                    $hits[$type] = $p;
                }
            }
        }
        if (count($hits) > 1) {
            return ['value' => null, 'evidence' => implode(' / ', array_column($hits, 'text')), 'unclear' => 'More than one certificate type is printed: ' . implode(', ', array_keys($hits)) . '.'];
        }
        if (count($hits) === 1) {
            $p = reset($hits);
            $type = key($hits);
            // Keep the capitals as printed. StatusService matches it to the type ignoring capitals.
            $start = mb_stripos($p['text'], $type);
            $printed = $start === false ? $type : mb_substr($p['text'], $start, mb_strlen($type));
            return $p['min_conf'] < self::MIN_CONFIDENCE
                ? ['value' => null, 'evidence' => $p['text'], 'unclear' => "Could not be read with certainty (OCR confidence {$p['min_conf']}%)."]
                : ['value' => $printed, 'evidence' => $p['text'], 'unclear' => null];
        }
        // Not a type we know: take the highest title that names a certificate, licence, card or permit.
        foreach ($phrases as $p) {
            $t = $this->labelText($p);
            if (preg_match('/(certificate|licence|license|card|permit)/', $t)
                && !preg_match('/^certificate of (completion|achievement|attendance)$|\b(no\.?|number)$/', $t)
                && !preg_match('/report loss|carry this/', $t)) {
                return $p['min_conf'] < self::MIN_CONFIDENCE
                    ? ['value' => null, 'evidence' => $p['text'], 'unclear' => "Could not be read with certainty (OCR confidence {$p['min_conf']}%)."]
                    : ['value' => $p['text'], 'evidence' => $p['text'], 'unclear' => null];
            }
        }
        return ['value' => null, 'evidence' => null, 'unclear' => 'No certificate type could be found on the document.'];
    }

    /** The nearest phrase on the same row, to the right of the label. */
    private function rightOf(array $label, array $phrases): ?array
    {
        $best = null;
        foreach ($phrases as $p) {
            $dx = $p['left'] - $label['right'];
            if ($p === $label || $dx < 0 || $dx > 25 * $label['h'] || abs($p['y'] - $label['y']) > 0.6 * $label['h']) {
                continue;
            }
            if ($best === null || $dx < $best['left'] - $label['right']) {
                $best = $p;
            }
        }
        return $best;
    }

    /** The nearest phrase under the label that overlaps it sideways, within about two lines. */
    private function below(array $label, array $phrases): ?array
    {
        $best = null;
        foreach ($phrases as $p) {
            $dy = $p['y'] - $label['y'];
            $overlap = min($p['right'], $label['right'] + 2 * $label['h']) - max($p['left'], $label['left'] - 2 * $label['h']);
            if ($p === $label || $dy < 0.5 * $label['h'] || $dy > 3 * $label['h'] || $overlap <= 0) {
                continue;
            }
            if ($best === null || $dy < $best['y'] - $label['y']) {
                $best = $p;
            }
        }
        return $best;
    }

    /**
     * Groups words into phrases: words on the same row with small gaps. Rows are straightened for a tilted photo.
     * @return array each ['text', 'left', 'right', 'y', 'h', 'min_conf']
     */
    private function phrases(array $words): array
    {
        $words = array_values(array_filter($words, fn($w) => trim($w['text']) !== ''));
        // A word far taller than normal text is a picture (photo box, seal), not text.
        $heights = array_column($words, 'height');
        sort($heights);
        $normal = $heights ? $heights[intdiv(count($heights), 2)] : 0;
        $words = array_values(array_filter($words, fn($w) => $w['height'] <= 2.5 * $normal));
        $slope = $this->skew($words);
        foreach ($words as &$w) {
            $w['y'] = $w['top'] + $w['height'] / 2 - $slope * ($w['left'] + $w['width'] / 2);
        }
        unset($w);
        usort($words, fn($a, $b) => [$a['y'], $a['left']] <=> [$b['y'], $b['left']]);

        // Rows first, then split each row where the gap is large.
        $rows = [];
        foreach ($words as $w) {
            $placed = false;
            foreach ($rows as &$row) {
                if (abs($row['y'] - $w['y']) < 0.5 * min($row['h'], $w['height'])) {
                    $row['words'][] = $w;
                    $placed = true;
                    break;
                }
            }
            unset($row);
            if (!$placed) {
                $rows[] = ['y' => $w['y'], 'h' => $w['height'], 'words' => [$w]];
            }
        }
        $phrases = [];
        foreach ($rows as $row) {
            usort($row['words'], fn($a, $b) => $a['left'] <=> $b['left']);
            $group = [];
            foreach ($row['words'] as $w) {
                $last = end($group);
                if ($last && $w['left'] - ($last['left'] + $last['width']) > 2.2 * min($last['height'], $w['height'])) {
                    $phrases[] = $this->phrase($group);
                    $group = [];
                }
                $group[] = $w;
            }
            if ($group) {
                $phrases[] = $this->phrase($group);
            }
        }
        usort($phrases, fn($a, $b) => [$a['y'], $a['left']] <=> [$b['y'], $b['left']]);
        return $phrases;
    }

    private function phrase(array $group): array
    {
        $last = end($group);
        return [
            'text' => implode(' ', array_column($group, 'text')),
            'left' => $group[0]['left'],
            'right' => $last['left'] + $last['width'],
            'y' => array_sum(array_column($group, 'y')) / count($group),
            'h' => max(array_column($group, 'height')),
            'min_conf' => (int) min(array_column($group, 'conf')),
        ];
    }

    /** How much the photo is tilted, from neighbouring confident words on the same Tesseract line. */
    private function skew(array $words): float
    {
        $slopes = [];
        $byLine = [];
        foreach ($words as $w) {
            if ($w['conf'] >= 85 && $w['height'] < 60) {
                $byLine[$w['line']][] = $w;
            }
        }
        foreach ($byLine as $line) {
            usort($line, fn($a, $b) => $a['left'] <=> $b['left']);
            for ($i = 1; $i < count($line); $i++) {
                $a = $line[$i - 1];
                $b = $line[$i];
                $dx = ($b['left'] + $b['width'] / 2) - ($a['left'] + $a['width'] / 2);
                if ($dx > 20) {
                    $slopes[] = (($b['top'] + $b['height']) - ($a['top'] + $a['height'])) / $dx;
                }
            }
        }
        if (!$slopes) {
            return 0.0;
        }
        sort($slopes);
        return max(-0.2, min(0.2, $slopes[intdiv(count($slopes), 2)]));
    }

    /** Runs Tesseract and returns its words with position and confidence. */
    private function ocr(string $path, int $mode): array
    {
        $process = proc_open(
            [$this->tesseract(), $path, 'stdout', '--psm', (string) $mode, 'tsv'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start Tesseract');
        }
        $tsv = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0 || $tsv === '') {
            throw new RuntimeException('Tesseract failed: ' . substr($error, 0, 300));
        }
        $words = [];
        foreach (array_slice(explode("\n", trim($tsv)), 1) as $row) {
            $c = explode("\t", $row);
            if (count($c) >= 12 && (float) $c[10] >= 0 && trim($c[11]) !== '') {
                $words[] = [
                    'text' => trim($c[11]), 'conf' => (float) $c[10], 'line' => "$c[2].$c[3].$c[4]",
                    'left' => (int) $c[6], 'top' => (int) $c[7], 'width' => (int) $c[8], 'height' => (int) $c[9],
                ];
            }
        }
        return $words;
    }

    /** Tesseract from PATH, or where the Windows installer puts it. */
    private function tesseract(): string
    {
        foreach (['C:\\Program Files\\Tesseract-OCR\\tesseract.exe', 'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe', '/opt/homebrew/bin/tesseract', '/usr/local/bin/tesseract', '/usr/bin/tesseract'] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return 'tesseract';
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

    private function labelText(array $phrase): string
    {
        return trim(preg_replace('/\s+/', ' ', strtolower(rtrim($phrase['text'], ': '))));
    }

    /** For comparing text: ignores capitals and spacing, nothing else. */
    private function key(?string $value): string
    {
        return $value === null ? '' : mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));
    }
}
