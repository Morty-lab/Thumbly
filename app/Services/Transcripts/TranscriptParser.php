<?php

namespace App\Services\Transcripts;

/**
 * Normalises pasted or uploaded transcripts into plain prose. Subtitle formats
 * (SRT / WebVTT) lose their cue numbers, timestamps, and styling tags.
 */
class TranscriptParser
{
    public const EXTENSIONS = ['txt', 'md', 'srt', 'vtt'];

    public function parse(string $content, ?string $extension = null): string
    {
        $content = $this->toUtf8($content);
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $extension = strtolower((string) $extension);

        if (in_array($extension, ['srt', 'vtt'], true) || $this->looksLikeSubtitles($content)) {
            $content = $this->stripSubtitleMarkup($content);
        }

        // Collapse runs of blank lines and trailing spaces.
        $content = preg_replace('/[ \t]+\n/', "\n", $content);
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        return trim($content);
    }

    public function looksLikeSubtitles(string $content): bool
    {
        return str_starts_with(ltrim($content, "\xEF\xBB\xBF \n"), 'WEBVTT')
            || preg_match_all('/\d{1,2}:\d{2}:\d{2}[,.]\d{1,3}\s*-->/', $content) >= 2;
    }

    private function stripSubtitleMarkup(string $content): string
    {
        $lines = [];
        $previous = null;
        $skipBlock = false;

        foreach (explode("\n", $content) as $line) {
            $line = trim($line);

            if ($line === '') {
                $skipBlock = false;

                continue;
            }

            // WebVTT header and metadata blocks.
            if (preg_match('/^(WEBVTT|NOTE|STYLE|REGION)\b/', $line)) {
                $skipBlock = true;

                continue;
            }

            if ($skipBlock || ctype_digit($line) || str_contains($line, '-->')) {
                continue;
            }

            $line = strip_tags($line);                    // <v Speaker>, <i>, <c.color>
            $line = preg_replace('/\{\\\\[^}]*\}/', '', $line); // {\an8}-style SSA tags
            $line = trim(html_entity_decode($line, ENT_QUOTES | ENT_HTML5));

            // Auto-captions repeat each line as it scrolls; keep one copy.
            if ($line === '' || $line === $previous) {
                continue;
            }

            $lines[] = $line;
            $previous = $line;
        }

        return implode("\n", $lines);
    }

    private function toUtf8(string $content): string
    {
        if (str_starts_with($content, "\xFF\xFE") || str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16');
        } elseif (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        return ltrim($content, "\xEF\xBB\xBF");
    }
}
