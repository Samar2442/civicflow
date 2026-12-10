<?php

namespace App\Services;

class TextSimilarityService
{
    private const STOPWORDS = [
        'the', 'a', 'an', 'and', 'or', 'of', 'to', 'in', 'on', 'at', 'is', 'are', 'was',
        'were', 'with', 'for', 'near', 'by', 'from', 'this', 'that', 'it', 'be', 'has', 'have',
    ];

    /**
     * @return array<int, string>
     */
    public function tokenize(string $text): array
    {
        $clean = strtolower($text);
        $clean = preg_replace('/[^a-z0-9\s]/', ' ', $clean) ?? '';
        $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? '';

        if ($clean === '') {
            return [];
        }

        $tokens = array_filter(
            explode(' ', $clean),
            fn (string $t) => strlen($t) > 1 && ! in_array($t, self::STOPWORDS, true)
        );

        return array_values(array_unique($tokens));
    }

    public function similarityScore(string $textA, string $textB): float
    {
        $tokensA = $this->tokenize($textA);
        $tokensB = $this->tokenize($textB);

        if ($tokensA === [] || $tokensB === []) {
            return 0.0;
        }

        $intersection = count(array_intersect($tokensA, $tokensB));
        $union = count(array_unique(array_merge($tokensA, $tokensB)));
        $jaccard = $union > 0 ? ($intersection / $union) * 100 : 0.0;

        $normA = implode(' ', $tokensA);
        $normB = implode(' ', $tokensB);
        similar_text($normA, $normB, $charPercent);

        return round(($jaccard * 0.65) + ($charPercent * 0.35), 2);
    }
}
