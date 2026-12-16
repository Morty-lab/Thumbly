<?php

namespace App\Services\Matching;

/**
 * Cheap lexical similarity used for title similarity and for pre-filtering
 * candidates before the (rate-limited) AI scores them in detail.
 */
class TextSimilarity
{
    private const STOPWORDS = [
        'a', 'about', 'after', 'all', 'also', 'am', 'an', 'and', 'any', 'are', 'as', 'at', 'be', 'because', 'been',
        'before', 'being', 'but', 'by', 'can', 'could', 'did', 'do', 'does', 'doing', 'don', 'down', 'each', 'even',
        'for', 'from', 'get', 'got', 'had', 'has', 'have', 'he', 'her', 'here', 'him', 'his', 'how', 'i', 'if', 'in',
        'into', 'is', 'it', 'its', 'just', 'know', 'like', 'll', 'me', 'more', 'most', 'my', 'no', 'not', 'now', 'of',
        'off', 'oh', 'ok', 'okay', 'on', 'one', 'only', 'or', 'other', 'our', 'out', 'over', 're', 'really', 'right',
        's', 'say', 'so', 'some', 'such', 't', 'than', 'that', 'the', 'their', 'them', 'then', 'there', 'these',
        'they', 'thing', 'things', 'this', 'those', 'through', 'to', 'too', 'um', 'uh', 'up', 'us', 've', 'very',
        'was', 'way', 'we', 'well', 'were', 'what', 'when', 'where', 'which', 'while', 'who', 'why', 'will', 'with',
        'would', 'yeah', 'you', 'your', 'going', 'gonna', 'want', 'think', 'see', 'go', 'let', 'make', 'yes',
    ];

    /** @return array<string, int> term => count */
    public static function terms(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
        $stop = array_flip(self::STOPWORDS);
        $counts = [];

        foreach ($words as $word) {
            if (isset($stop[$word]) || mb_strlen($word) < 2) {
                continue;
            }
            $word = self::stem($word);
            $counts[$word] = ($counts[$word] ?? 0) + 1;
        }

        return $counts;
    }

    /** Cosine similarity of two term-count vectors, 0..1. */
    public static function cosine(array $a, array $b, array $idf = []): float
    {
        $dot = $normA = $normB = 0.0;

        foreach ($a as $term => $count) {
            $weight = $count * ($idf[$term] ?? 1.0);
            $normA += $weight ** 2;
            if (isset($b[$term])) {
                $dot += $weight * $b[$term] * ($idf[$term] ?? 1.0);
            }
        }
        foreach ($b as $term => $count) {
            $normB += ($count * ($idf[$term] ?? 1.0)) ** 2;
        }

        return ($normA && $normB) ? $dot / (sqrt($normA) * sqrt($normB)) : 0.0;
    }

    /**
     * Title similarity, 0..100: how much of the candidate title's vocabulary is
     * shared with the reference (title, topic, keywords). Uses the overlap
     * coefficient so a short title is not penalised against a long reference.
     */
    public static function titleScore(string $candidateTitle, string $reference): int
    {
        $a = array_keys(self::terms($candidateTitle));
        $b = array_keys(self::terms($reference));

        if ($a === [] || $b === []) {
            return 0;
        }

        $overlap = count(array_intersect($a, $b)) / min(count($a), count($b));
        $cosine = self::cosine(array_fill_keys($a, 1), array_fill_keys($b, 1));

        return (int) round(100 * (0.6 * $overlap + 0.4 * $cosine));
    }

    /** Smoothed inverse document frequency over a set of term vectors. */
    public static function idf(array $documents): array
    {
        $df = [];
        foreach ($documents as $terms) {
            foreach (array_keys($terms) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        $n = count($documents);

        return array_map(fn ($count) => log(($n + 1) / ($count + 0.5)) + 1, $df);
    }

    /** Terms two texts share, most significant first (for fallback explanations). */
    public static function sharedTerms(array $a, array $b, int $limit = 6): array
    {
        $shared = array_intersect_key($a, $b);
        arsort($shared);

        return array_slice(array_keys($shared), 0, $limit);
    }

    private static function stem(string $word): string
    {
        // Light plural/verb folding; enough for matching, not linguistics.
        if (str_ends_with($word, 'ss')) {
            return $word; // business, process
        }

        foreach (['ies' => 'y', 'ing' => '', 's' => ''] as $suffix => $replacement) {
            if (mb_strlen($word) > strlen($suffix) + 3 && str_ends_with($word, $suffix)) {
                return mb_substr($word, 0, -strlen($suffix)).$replacement;
            }
        }

        return $word;
    }
}
