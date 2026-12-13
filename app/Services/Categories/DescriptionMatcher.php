<?php

namespace App\Services\Categories;

/**
 * Compares transaction descriptions with rule phrases.
 *
 * Both sides are normalised the same way: capitals, punctuation turned into
 * spaces, single spaces. A phrase matches when its words appear together in
 * the description, so "MTN" matches "AIRTIME/MTN/0803…" but not "MTNL".
 */
class DescriptionMatcher
{
    /**
     * Words that change from row to row for the same payee, so they're left
     * out of a suggested phrase.
     */
    private const array ChangingWords = [
        'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'SEPT', 'OCT', 'NOV', 'DEC',
        'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER',
    ];

    /** Most words kept in a suggested phrase. */
    private const int MaxSuggestedWords = 6;

    /**
     * Normalise a description or phrase for comparing.
     */
    public static function normalise(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtoupper($text)) ?? '');
    }

    /**
     * Determine whether a description contains a (normalised) phrase.
     */
    public static function matches(string $description, string $phrase): bool
    {
        return $phrase !== '' && str_contains(' '.self::normalise($description).' ', ' '.$phrase.' ');
    }

    /**
     * Suggest a phrase that would catch other payments like this one: the
     * description's words without numbers, dates and single letters, which
     * usually differ each time. Null when nothing useful is left.
     */
    public static function suggestPhrase(string $description): ?string
    {
        $words = array_filter(
            explode(' ', self::normalise($description)),
            fn (string $word): bool => mb_strlen($word) > 1
                && preg_match('/\d/', $word) !== 1
                && ! in_array($word, self::ChangingWords, true),
        );

        $phrase = mb_substr(implode(' ', array_slice(array_values($words), 0, self::MaxSuggestedWords)), 0, 100);

        return mb_strlen($phrase) >= 3 ? trim($phrase) : null;
    }
}
