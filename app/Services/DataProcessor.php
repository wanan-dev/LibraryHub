<?php

declare(strict_types=1);

// Таблиця 3.2, задача 7.
function minDigit(int $number): int
{
    return min(array_map('intval', str_split((string) $number)));
}

// Таблиця 3.3, задача 4.
function swapFirstLastWords(string $text): string
{
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

    if (count($words) > 1) {
        $last = count($words) - 1;
        [$words[0], $words[$last]] = [$words[$last], $words[0]];
    }

    return implode(' ', $words);
}

// Таблиця 3.4, задача 7.
function digitsBeforeLetters(string $text): string
{
    $digits = preg_replace('/[^0-9]/u', '', $text);
    $letters = preg_replace('/[^\p{L}]/u', '', $text);

    return $digits.$letters;
}
