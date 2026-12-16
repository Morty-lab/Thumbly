<?php

namespace Tests\Feature;

use App\Services\Ai\AiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.order' => ['groq', 'gemini', 'openrouter', 'mistral'],
            'ai.strategy' => 'round_robin',
            'ai.providers.groq.key' => 'k1',
            'ai.providers.gemini.key' => 'k2',
            'ai.providers.openrouter.key' => 'k3',
            'ai.providers.mistral.key' => 'k4',
        ]);
    }

    private function ok(): \GuzzleHttp\Promise\PromiseInterface
    {
        return Http::response(['choices' => [['message' => ['content' => '{"ok":true}']]]]);
    }

    public function test_round_robin_alternates_primaries_and_never_touches_backups_while_they_work(): void
    {
        Http::fake([
            'api.groq.com/*' => $this->ok(),
            'generativelanguage.googleapis.com/*' => $this->ok(),
            'openrouter.ai/*' => $this->ok(),
            'api.mistral.ai/*' => $this->ok(),
        ]);

        $client = new AiClient;
        $served = array_map(fn () => $client->json('s', 'u')['provider'], range(1, 4));

        $this->assertSame(['groq', 'gemini', 'groq', 'gemini'], $served);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'openrouter.ai') || str_contains($r->url(), 'mistral.ai'));
    }

    public function test_backups_take_over_only_when_every_primary_fails(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response(['error' => ['message' => 'down']], 503),
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota exhausted']], 429),
            'api.mistral.ai/*' => Http::response(['message' => 'You need a subscription'], 402),
            'openrouter.ai/*' => $this->ok(),
        ]);

        $this->assertSame('openrouter', (new AiClient)->json('s', 'u')['provider']);
        $this->assertTrue(Cache::has('ai:cooldown:groq'));
        $this->assertTrue(Cache::has('ai:cooldown:gemini'));
    }
}
