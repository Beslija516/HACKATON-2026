<?php

class WorkFieldService
{
    /** Fields where every searched word starts a word in the name or keywords. Matches in the name come first. */
    public function search(string $text): array
    {
        $inName = [];
        $inKeywords = [];
        foreach ((new WorkFieldDao())->getAll() as $field) {
            $result = ['work_field_id' => $field['work_field_id'], 'name' => $field['name']];
            if ($this->matches($text, $field['name'])) {
                $inName[] = $result;
            } elseif ($this->matches($text, $field['name'] . ' ' . $field['keywords'])) {
                $inKeywords[] = $result;
            }
        }
        return [...$inName, ...$inKeywords];
    }

    private function matches(string $search, string $text): bool
    {
        $words = $this->words($text);
        foreach ($this->words($search) as $searched) {
            if (!array_filter($words, fn($word) => str_starts_with($word, $searched))) {
                return false;
            }
        }
        return true;
    }

    private function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
