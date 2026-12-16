<?php

namespace App\Services\Analysis;

use App\Models\LibraryVideo;
use App\Services\Ai\AiClient;
use App\Services\Transcripts\TextChunker;

/** Gives each library video a topic, keywords, and short summary for matching. */
class LibraryIndexer
{
    public function __construct(private AiClient $ai) {}

    public function index(LibraryVideo $video): void
    {
        $excerpt = TextChunker::excerpt($video->transcript, config('ai.max_direct_chars'));
        $sequence = $video->sequence_title ?: '(none)';

        $result = $this->ai->json(
            'You catalogue videos for a content library. Base everything on the transcript only. Reply with one JSON object and nothing else.',
            <<<PROMPT
            Catalogue this video so it can be matched against new transcripts later.

            Return JSON:
            {
              "topic": "the main subject, as a short phrase",
              "keywords": ["8-15 keywords or short phrases"],
              "summary": "2-3 sentences on what the video covers and its message"
            }

            VIDEO TITLE: {$video->title}
            SEQUENCE TITLE: {$sequence}
            TRANSCRIPT:
            {$excerpt}
            PROMPT,
        );

        $video->fill([
            'topic' => AiScores::text($result['data']['topic'] ?? '', 200) ?: null,
            'keywords' => AiScores::list($result['data']['keywords'] ?? [], 20),
            'summary' => AiScores::text($result['data']['summary'] ?? '', 1200) ?: null,
            'index_status' => 'indexed',
            'index_error' => null,
        ])->save();
    }
}
