<?php
/** Filtre simple de langage inapproprié : français, anglais et tunisien (translittération). */
function af_bad_word_list(): array
{
    return [
        'fuck', 'fucking', 'motherfucker', 'shit', 'bullshit', 'bitch', 'bastard', 'asshole', 'dickhead', 'dick', 'pussy',
        'merde', 'putain', 'connard', 'connasse', 'encule', 'enculee', 'salope', 'pute', 'bordel', 'fdp',
        'zebi', 'zebbi', 'zab', 'nik', 'nikom', 'nikmok', 'nikomha', 'kos om', 'kos omek', 'kos omek',
        '9a7ba', '9ahba', 'kahba', '3asba', '3asba', 'hmar', 'bhim', 'mnik', 'mnayek'
    ];
}
function af_contains_bad_words(string $text): bool
{
    $text = mb_strtolower(str_replace(["’", "'", '-', '_'], ' ', $text), 'UTF-8');
    foreach (af_bad_word_list() as $word) {
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu';
        if (preg_match($pattern, $text)) return true;
    }
    return false;
}
