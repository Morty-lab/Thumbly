<?php

namespace Tests\Unit;

use App\Services\Ai\JsonExtractor;
use App\Services\Matching\TextSimilarity;
use App\Services\Transcripts\TextChunker;
use App\Services\Transcripts\TranscriptParser;
use PHPUnit\Framework\TestCase;

class TextToolsTest extends TestCase
{
    public function test_json_extractor_handles_fences_reasoning_and_chatter(): void
    {
        $this->assertSame(['a' => 1], JsonExtractor::decode('{"a":1}'));
        $this->assertSame(['a' => 1], JsonExtractor::decode("```json\n{\"a\":1}\n```"));
        $this->assertSame(['a' => 1], JsonExtractor::decode("<think>{\"no\":0}</think>Sure! Here it is: {\"a\":1} Hope that helps."));
        $this->assertNull(JsonExtractor::decode('no json here'));
    }

    public function test_vtt_parsing_drops_header_timestamps_tags_and_repeats(): void
    {
        $vtt = "WEBVTT\nKind: captions\n\n00:00:00.000 --> 00:00:02.000\n<v Ann>Hello there</v>\n\n00:00:02.000 --> 00:00:04.000\nHello there\n\n00:00:04.000 --> 00:00:06.000\nWelcome &amp; enjoy\n";

        $this->assertSame("Hello there\nWelcome & enjoy", (new TranscriptParser)->parse($vtt, 'vtt'));
    }

    public function test_chunker_respects_size_even_without_punctuation(): void
    {
        $text = str_repeat('word ', 1000);
        $chunks = TextChunker::chunk($text, 300);

        $this->assertGreaterThan(10, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(300, mb_strlen($chunk));
        }
        $this->assertSame(1000, array_sum(array_map(fn ($c) => str_word_count($c), $chunks)));
    }

    public function test_title_similarity_rewards_shared_vocabulary(): void
    {
        $reference = 'Solar savings for small homes Home solar power solar panels net metering';

        $this->assertGreaterThan(50, TextSimilarity::titleScore('Solar panels explained', $reference));
        $this->assertSame(0, TextSimilarity::titleScore('Sourdough baking basics', $reference));
    }
}
