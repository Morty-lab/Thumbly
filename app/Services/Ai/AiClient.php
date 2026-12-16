<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends JSON-producing prompts to whichever OpenAI-compatible provider is
 * available, rotating through the configured free tiers. A provider that hits a
 * rate limit, quota, or outage is cooled down and the next one is tried.
 */
class AiClient
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('ai');
    }

    /**
     * Run a prompt that must answer with a JSON object.
     *
     * @return array{data: array, provider: string}
     *
     * @throws AiUnavailableException when every provider fails
     */
    public function json(string $system, string $user): array
    {
        $errors = [];

        foreach ($this->attemptOrder() as $name) {
            try {
                $content = $this->send($name, $system, $user);
                $data = JsonExtractor::decode($content);

                if (! is_array($data)) {
                    throw new ProviderException('reply was not valid JSON');
                }

                return ['data' => $data, 'provider' => $name];
            } catch (ProviderException $e) {
                $errors[] = $this->label($name).': '.$e->getMessage();

                if ($e->cooldownSeconds > 0) {
                    $this->coolDown($name, $e->cooldownSeconds);
                }
            }
        }

        throw new AiUnavailableException('Every AI provider failed. '.implode(' | ', $errors));
    }

    /** Provider names that have an API key, in configured order. */
    public function configuredProviders(): array
    {
        $providers = $this->config['providers'];

        return array_values(array_filter(
            $this->config['order'],
            fn (string $name) => filled($providers[$name]['key'] ?? null),
        ));
    }

    /** Safe-to-display state of every known provider (never includes keys). */
    public function status(): array
    {
        return collect($this->config['providers'])->map(fn (array $p, string $name) => [
            'name' => $name,
            'label' => $p['label'],
            'model' => $p['model'],
            'configured' => filled($p['key'] ?? null),
            'cooling_until' => ($until = Cache::get($this->cooldownKey($name)))
                ? date(DATE_ATOM, $until)
                : null,
        ])->values()->all();
    }

    private function attemptOrder(): array
    {
        $names = $this->configuredProviders();

        if ($names === []) {
            throw new AiUnavailableException(
                'No AI provider is configured. Add at least one key (GROQ_API_KEY, GEMINI_API_KEY, OPENROUTER_API_KEY or MISTRAL_API_KEY) to .env.'
            );
        }

        // Backup-only providers never take a regular turn.
        [$primary, $fallback] = collect($names)->partition(fn ($name) => ! ($this->config['providers'][$name]['fallback'] ?? false));
        $primary = $primary->values()->all();

        if (($this->config['strategy'] ?? 'round_robin') === 'round_robin' && count($primary) > 1) {
            Cache::add('ai:round_robin', 0);
            $offset = ((int) Cache::increment('ai:round_robin') - 1) % count($primary);
            $primary = [...array_slice($primary, $offset), ...array_slice($primary, 0, $offset)];
        }

        // Providers that are cooling down go last: still tried if nothing else works.
        $resting = fn ($name) => Cache::has($this->cooldownKey($name));
        $ordered = collect([...$primary, ...$fallback->values()->all()]);

        return [...$ordered->reject($resting)->values(), ...$ordered->filter($resting)->values()];
    }

    private function send(string $name, string $system, string $user, bool $jsonMode = true): string
    {
        $provider = $this->config['providers'][$name];
        $useJsonMode = $jsonMode && ($provider['json_mode'] ?? false);

        $payload = [
            'model' => $provider['model'],
            'temperature' => $this->config['temperature'] ?? 0.2,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if ($useJsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $response = Http::withToken($provider['key'])
                ->acceptJson()
                ->connectTimeout(15)
                ->timeout($provider['timeout'] ?? $this->config['timeout'] ?? 90)
                ->withHeaders($name === 'openrouter' ? ['X-Title' => config('app.name')] : [])
                ->post(rtrim($provider['base_url'], '/').'/chat/completions', $payload);
        } catch (ConnectionException $e) {
            throw new ProviderException('could not connect ('.Str::limit($e->getMessage(), 120).')', $this->config['cooldown_seconds']);
        }

        if ($response->failed()) {
            // Some models reject response_format; retry once without it before giving up.
            if ($useJsonMode && $response->status() === 400 && Str::contains(Str::lower($response->body()), ['response_format', 'json'])) {
                return $this->send($name, $system, $user, jsonMode: false);
            }

            throw $this->failure($response);
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new ProviderException('empty reply');
        }

        return $content;
    }

    private function failure(Response $response): ProviderException
    {
        $status = $response->status();
        $message = $response->json('error.message') ?? $response->json('message') ?? Str::limit($response->body(), 160);
        $message = is_string($message) ? $message : json_encode($message);
        $looksLikeQuota = Str::contains(Str::lower($message), ['quota', 'exhausted', 'credit', 'per day', 'daily', 'billing']);

        $cooldown = match (true) {
            $status === 429 && is_numeric($response->header('Retry-After')) => max(5, (int) $response->header('Retry-After')),
            $status === 429 => $looksLikeQuota ? $this->config['quota_cooldown_seconds'] : $this->config['cooldown_seconds'],
            in_array($status, [401, 402, 403, 404], true) => $this->config['quota_cooldown_seconds'], // bad key, no credit, or retired model
            $status >= 500 => $this->config['cooldown_seconds'],
            default => 0,
        };

        return new ProviderException("HTTP {$status}: ".Str::limit($message, 200), $cooldown);
    }

    private function coolDown(string $name, int $seconds): void
    {
        Cache::put($this->cooldownKey($name), now()->addSeconds($seconds)->getTimestamp(), $seconds);
    }

    private function cooldownKey(string $name): string
    {
        return "ai:cooldown:{$name}";
    }

    private function label(string $name): string
    {
        return $this->config['providers'][$name]['label'] ?? $name;
    }
}
