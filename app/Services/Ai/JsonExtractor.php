<?php

namespace App\Services\Ai;

/**
 * Pulls a JSON object out of a model reply, tolerating code fences, reasoning
 * blocks, and chatter before or after the object (common on free models).
 */
class JsonExtractor
{
    public static function decode(string $content): ?array
    {
        $content = preg_replace('/<think>.*?<\/think>/is', '', $content) ?? $content;
        $content = trim($content);

        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/```(?:json)?\s*(.+?)```/is', $content, $fence)) {
            $decoded = json_decode(trim($fence[1]), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($content, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
