<?php

namespace App\Services\Transcripts;

class TextChunker
{
    /**
     * Split text into pieces of at most $size characters, breaking on paragraph,
     * then sentence, then word boundaries.
     *
     * @return list<string>
     */
    public static function chunk(string $text, int $size): array
    {
        $text = trim($text);
        if (mb_strlen($text) <= $size) {
            return $text === '' ? [] : [$text];
        }

        $units = preg_split('/(?<=[.!?])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $chunks = [];
        $current = '';

        foreach ($units as $unit) {
            // A single unit longer than a chunk (no punctuation in auto-captions): hard-wrap it.
            if (mb_strlen($unit) > $size && $current !== '') {
                $chunks[] = $current;
                $current = '';
            }

            while (mb_strlen($unit) > $size) {
                $cut = mb_strrpos(mb_substr($unit, 0, $size), ' ') ?: $size;
                $chunks[] = mb_substr($unit, 0, $cut);
                $unit = ltrim(mb_substr($unit, $cut));
            }

            if ($current !== '' && mb_strlen($current) + 1 + mb_strlen($unit) > $size) {
                $chunks[] = $current;
                $current = '';
            }

            $current = $current === '' ? $unit : $current.' '.$unit;
        }

        if (trim($current) !== '') {
            $chunks[] = $current;
        }

        return array_values(array_filter(array_map('trim', $chunks)));
    }

    /** A representative excerpt: beginning, middle, and end of long text. */
    public static function excerpt(string $text, int $max): string
    {
        $text = trim($text);
        $length = mb_strlen($text);
        if ($length <= $max) {
            return $text;
        }

        $part = intdiv($max, 3);

        return mb_substr($text, 0, $part)
            ."\n[…]\n".mb_substr($text, intdiv($length, 2) - intdiv($part, 2), $part)
            ."\n[…]\n".mb_substr($text, -$part);
    }
}
