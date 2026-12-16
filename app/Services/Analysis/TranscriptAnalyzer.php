<?php

namespace App\Services\Analysis;

use App\Services\Ai\AiClient;
use App\Services\Transcripts\TextChunker;

/**
 * Produces the written video summary: overview, main topic, key selling
 * points, plus the keywords and search queries the matchers use.
 */
class TranscriptAnalyzer
{
    private const SYSTEM = 'You analyse video transcripts for a video content team. '
        .'Base every statement only on the transcript; never invent facts, numbers, names or claims. '
        .'Reply with one JSON object and nothing else.';

    public function __construct(private AiClient $ai) {}

    /** @return array{summary: array, providers: list<string>} */
    public function analyze(string $transcript): array
    {
        $providers = [];
        $source = $transcript;
        $condensed = false;

        if (mb_strlen($transcript) > config('ai.max_direct_chars')) {
            [$source, $providers] = $this->condense($transcript);
            $condensed = true;
        }

        $result = $this->ai->json(self::SYSTEM, $this->prompt($source, $condensed));
        $providers[] = $result['provider'];

        return [
            'summary' => $this->normalize($result['data']),
            'providers' => array_values(array_unique($providers)),
        ];
    }

    /** Map step for long transcripts: dense notes per chunk, keeping every claim. */
    private function condense(string $transcript): array
    {
        $chunks = TextChunker::chunk($transcript, config('ai.chunk_chars'));
        $notes = [];
        $providers = [];

        foreach ($chunks as $i => $chunk) {
            $part = $i + 1;
            $result = $this->ai->json(self::SYSTEM, <<<PROMPT
                This is part {$part} of {$this->count($chunks)} of a long video transcript.
                Write dense notes on this part: what is discussed, every claim, benefit, offer, number, name and call to action.

                Return JSON: {"notes": "the notes as one or more short paragraphs"}

                TRANSCRIPT PART {$part}:
                {$chunk}
                PROMPT);

            $notes[] = "Part {$part}: ".AiScores::text($result['data']['notes'] ?? '', 4000);
            $providers[] = $result['provider'];
        }

        return [TextChunker::excerpt(implode("\n\n", $notes), config('ai.max_direct_chars')), $providers];
    }

    private function prompt(string $source, bool $condensed): string
    {
        $label = $condensed ? 'CONDENSED NOTES OF A LONG TRANSCRIPT' : 'TRANSCRIPT';

        return <<<PROMPT
            Analyse the content, context and message of this video transcript.

            Return JSON with exactly these keys:
            {
              "title": "a short descriptive working title, max 12 words",
              "overview": "3-5 sentences: what the video covers, its context, and the message it leaves the viewer with",
              "main_topic": "the main subject, as a short phrase",
              "subtopics": ["3-6 short phrases"],
              "key_selling_points": ["3-7 concise points: the strongest benefits, claims, offers or persuasive moments in the transcript. If it is not a sales video, its most important takeaways."],
              "audience": "who this content is for, one short phrase",
              "tone": "one to three words",
              "keywords": ["8-15 search keywords or short phrases"],
              "youtube_queries": ["3 distinct YouTube search queries, 3-7 words each, that would find other videos on the same topic and angle"]
            }

            {$label}:
            {$source}
            PROMPT;
    }

    private function normalize(array $data): array
    {
        $summary = [
            'title' => AiScores::text($data['title'] ?? '', 160),
            'overview' => AiScores::text($data['overview'] ?? '', 2000),
            'main_topic' => AiScores::text($data['main_topic'] ?? '', 200),
            'subtopics' => AiScores::list($data['subtopics'] ?? [], 8),
            'key_selling_points' => AiScores::list($data['key_selling_points'] ?? [], 10),
            'audience' => AiScores::text($data['audience'] ?? '', 200),
            'tone' => AiScores::text($data['tone'] ?? '', 60),
            'keywords' => AiScores::list($data['keywords'] ?? [], 20),
            'youtube_queries' => AiScores::list($data['youtube_queries'] ?? [], 5),
        ];

        if ($summary['main_topic'] === '' && $summary['overview'] === '') {
            throw new \UnexpectedValueException('The AI reply had no overview or main topic.');
        }

        if ($summary['youtube_queries'] === []) {
            $summary['youtube_queries'] = array_filter([$summary['main_topic']]);
        }

        return $summary;
    }

    private function count(array $items): int
    {
        return count($items);
    }
}
