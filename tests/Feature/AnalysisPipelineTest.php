<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\LibraryVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnalysisPipelineTest extends TestCase
{
    use RefreshDatabase;

    private const TRANSCRIPT = 'Today we look at solar panels for small homes. Solar panel installation cuts your power bill by up to forty percent. '
        .'We explain inverters, battery storage, and how net metering pays you back. Book a free roof assessment this month.';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.order' => ['groq', 'gemini'],
            'ai.strategy' => 'failover',
            'ai.providers.groq.key' => 'test-groq',
            'ai.providers.gemini.key' => 'test-gemini',
            'ai.providers.openrouter.key' => null,
            'ai.providers.mistral.key' => null,
            'services.youtube.key' => 'test-youtube',
        ]);
    }

    public function test_full_pipeline_rotates_past_a_rate_limited_provider_and_ranks_both_sources(): void
    {
        $this->fakeApis();

        $solar = LibraryVideo::create(['title' => 'Solar panels explained', 'sequence_title' => 'Home Energy 101', 'transcript' => 'Solar panels and inverters for homes, battery storage and net metering savings.']);
        LibraryVideo::create(['title' => 'Sourdough baking basics', 'transcript' => 'How to feed a sourdough starter and bake bread at home.']);

        $response = $this->postJson('/api/analyses', ['transcript' => self::TRANSCRIPT])->assertCreated();
        $analysis = Analysis::findOrFail($response->json('id'));

        $this->assertSame('completed', $analysis->status);
        $this->assertSame('Home solar power', $analysis->summary['main_topic']);
        $this->assertSame('Solar savings for small homes', $analysis->title);

        // Groq answered 429, so Gemini served the request and Groq is cooling down.
        $this->assertSame('gemini', $analysis->steps['summary']['provider']);
        $this->assertTrue(Cache::has('ai:cooldown:groq'));

        // Local: the solar video ranks first; the off-topic one is dropped as noise.
        $this->assertSame('done', $analysis->steps['local']['status']);
        $this->assertCount(1, $analysis->local_results);
        $this->assertSame($solar->id, $analysis->local_results[0]['library_video_id']);
        $this->assertSame('Home Energy 101', $analysis->local_results[0]['sequence_title']);
        $this->assertGreaterThan(50, $analysis->local_results[0]['title_similarity']);

        // YouTube: ranked by combined score, with link, channel and views.
        $this->assertSame('done', $analysis->steps['youtube']['status']);
        $top = $analysis->youtube_results[0];
        $this->assertSame('https://www.youtube.com/watch?v=vid1', $top['url']);
        $this->assertSame('Solar Channel', $top['channel']);
        $this->assertSame(250000, $top['views']);
        $scores = array_column($analysis->youtube_results, 'score');
        $this->assertSame($scores, collect($scores)->sortDesc()->values()->all());
        $this->assertNotContains('vid3', array_column($analysis->youtube_results, 'video_id'));
    }

    public function test_youtube_step_is_skipped_without_a_key_but_the_rest_completes(): void
    {
        config(['services.youtube.key' => null]);
        $this->fakeApis();

        $id = $this->postJson('/api/analyses', ['transcript' => self::TRANSCRIPT])->json('id');
        $analysis = Analysis::findOrFail($id);

        $this->assertSame('completed', $analysis->status);
        $this->assertSame('skipped', $analysis->steps['youtube']['status']);
        $this->assertSame('done', $analysis->steps['local']['status']);
        $this->assertStringContainsString('library is empty', $analysis->steps['local']['note']);
    }

    public function test_analysis_fails_clearly_when_no_ai_key_is_configured(): void
    {
        config(['ai.providers.groq.key' => null, 'ai.providers.gemini.key' => null]);
        Http::fake();

        $id = $this->postJson('/api/analyses', ['transcript' => self::TRANSCRIPT])->json('id');
        $analysis = Analysis::findOrFail($id);

        $this->assertSame('failed', $analysis->status);
        $this->assertStringContainsString('No AI provider is configured', $analysis->error);
        $this->assertSame('skipped', $analysis->steps['youtube']['status']);
    }

    public function test_uploaded_srt_is_stripped_to_plain_text(): void
    {
        $this->fakeApis();
        $srt = "1\n00:00:01,000 --> 00:00:03,000\nSolar panels for small homes.\n\n2\n00:00:03,000 --> 00:00:06,000\n<i>Cut your power bill by forty percent.</i>\n";

        $id = $this->post('/api/analyses', [
            'transcript_file' => UploadedFile::fake()->createWithContent('talk.srt', $srt),
        ], ['Accept' => 'application/json'])->assertCreated()->json('id');

        $analysis = Analysis::findOrFail($id);
        $this->assertSame("Solar panels for small homes.\nCut your power bill by forty percent.", $analysis->transcript);
        $this->assertSame('talk.srt', $analysis->source_name);
    }

    public function test_input_validation(): void
    {
        $this->postJson('/api/analyses', [])->assertUnprocessable()->assertJsonValidationErrors('transcript');
        $this->postJson('/api/analyses', ['transcript' => 'too short'])->assertUnprocessable();
        $this->post('/api/analyses', ['transcript_file' => UploadedFile::fake()->create('deck.pdf', 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('transcript_file');
    }

    public function test_library_video_with_thumbnail_is_stored_and_indexed(): void
    {
        Storage::fake('public');
        $this->fakeApis();

        $response = $this->post('/api/library', [
            'title' => 'Solar panels explained',
            'sequence_title' => 'Home Energy 101',
            'transcript' => 'Solar panels and inverters for homes, battery storage and net metering savings.',
            'thumbnail' => UploadedFile::fake()->image('thumb.jpg', 640, 360),
        ], ['Accept' => 'application/json'])->assertCreated();

        $video = LibraryVideo::findOrFail($response->json('id'));
        Storage::disk('public')->assertExists($video->thumbnail_path);
        $this->assertSame('indexed', $video->index_status);
        $this->assertSame('Home solar energy', $video->topic);

        $this->deleteJson("/api/library/{$video->id}")->assertNoContent();
        Storage::disk('public')->assertMissing($video->thumbnail_path);
    }

    public function test_status_endpoint_never_leaks_keys(): void
    {
        $body = $this->getJson('/api/system/status')->assertOk()->getContent();

        $this->assertStringNotContainsString('test-groq', $body);
        $this->assertStringNotContainsString('test-youtube', $body);
        $this->assertStringContainsString('"configured":true', $body);
    }

    /** Groq is rate limited; Gemini answers each prompt type; YouTube returns three videos. */
    private function fakeApis(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response(['error' => ['message' => 'Rate limit reached']], 429, ['Retry-After' => '30']),
            'generativelanguage.googleapis.com/*' => function (Request $request) {
                $prompt = $request['messages'][1]['content'];

                $reply = match (true) {
                    str_contains($prompt, 'Catalogue this video') => [
                        'topic' => 'Home solar energy', 'keywords' => ['solar', 'inverter'], 'summary' => 'Explains home solar.',
                    ],
                    str_contains($prompt, 'LIBRARY VIDEOS') => ['matches' => $this->scoreLibrary($prompt)],
                    str_contains($prompt, 'YOUTUBE VIDEOS') => ['videos' => [
                        ['n' => 1, 'topic_relevance' => 95, 'transcript_similarity' => 90, 'explanation' => 'Same topic: home solar savings.'],
                        ['n' => 2, 'topic_relevance' => 70, 'transcript_similarity' => 55, 'explanation' => 'Covers batteries only.'],
                        ['n' => 3, 'topic_relevance' => 5, 'transcript_similarity' => 3, 'explanation' => 'Unrelated.'],
                    ]],
                    default => [
                        'title' => 'Solar savings for small homes',
                        'overview' => 'A pitch for home solar installation.',
                        'main_topic' => 'Home solar power',
                        'subtopics' => ['inverters', 'battery storage', 'net metering'],
                        'key_selling_points' => ['Cuts power bill by up to 40%', 'Free roof assessment'],
                        'keywords' => ['solar panels', 'home solar', 'net metering', 'inverters'],
                        'youtube_queries' => ['home solar panel savings', 'solar battery storage explained'],
                    ],
                };

                // Wrapped in a code fence, like many free models do.
                return Http::response(['choices' => [['message' => ['content' => "```json\n".json_encode($reply)."\n```"]]]]);
            },
            'www.googleapis.com/youtube/v3/search*' => Http::response(['items' => [
                ['id' => ['videoId' => 'vid1']], ['id' => ['videoId' => 'vid2']], ['id' => ['videoId' => 'vid3']],
            ]]),
            'www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => [
                $this->ytVideo('vid1', 'Home solar panels: real savings', 'Solar Channel', 250000),
                $this->ytVideo('vid2', 'Solar battery storage explained', 'Battery Lab', 1200000),
                $this->ytVideo('vid3', 'Solar eclipse timelapse', 'Sky Cam', 9000000),
            ]]),
        ]);
    }

    /** Scores whichever candidates the matcher sent, by title. */
    private function scoreLibrary(string $prompt): array
    {
        preg_match_all('/"n": (\d+),\s+"title": "([^"]+)"/', $prompt, $m, PREG_SET_ORDER);

        return array_map(fn ($match) => [
            'n' => (int) $match[1],
            'topic_relevance' => str_contains($match[2], 'Solar') ? 92 : 4,
            'explanation' => str_contains($match[2], 'Solar') ? 'Covers the same home solar topic.' : 'Unrelated.',
        ], $m);
    }

    private function ytVideo(string $id, string $title, string $channel, int $views): array
    {
        return [
            'id' => $id,
            'snippet' => [
                'title' => $title, 'channelTitle' => $channel, 'channelId' => 'UC'.$id, 'description' => $title,
                'publishedAt' => '2026-01-01T00:00:00Z', 'thumbnails' => ['high' => ['url' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg"]],
            ],
            'statistics' => ['viewCount' => (string) $views],
        ];
    }
}
