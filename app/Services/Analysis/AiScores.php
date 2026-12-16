<?php

namespace App\Services\Analysis;

/** Small helpers for cleaning up model output. */
class AiScores
{
    /** Clamp a model-given score to an int 0..100, accepting 0..1 fractions too. */
    public static function score(mixed $value): int
    {
        if (! is_numeric($value)) {
            return 0;
        }

        $value = (float) $value;
        if ($value > 0 && $value <= 1 && floor($value) != $value) {
            $value *= 100;
        }

        return (int) max(0, min(100, round($value)));
    }

    public static function text(mixed $value, int $limit = 600): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
    }

    /** @return list<string> */
    public static function list(mixed $value, int $max): array
    {
        if (is_string($value)) {
            $value = preg_split('/\s*[,;\n]\s*/', $value);
        }

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_slice(array_unique(array_filter(array_map(
            fn ($item) => is_string($item) ? trim($item, " \t\n-•*") : '',
            $value,
        ))), 0, $max));
    }

    /**
     * Index a model's scored list by the candidate number it was given.
     *
     * @return array<int, array>
     */
    public static function byIndex(array $data, string $listKey): array
    {
        $items = $data[$listKey] ?? (array_is_list($data) ? $data : []);
        $indexed = [];

        foreach ((array) $items as $item) {
            if (is_array($item) && isset($item['n']) && is_numeric($item['n'])) {
                $indexed[(int) $item['n']] = $item;
            }
        }

        return $indexed;
    }
}
