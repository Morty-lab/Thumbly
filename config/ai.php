<?php

/*
|--------------------------------------------------------------------------
| AI providers
|--------------------------------------------------------------------------
|
| Every provider here speaks the OpenAI-compatible /chat/completions API, so
| one client can rotate through them. A provider without a key is skipped.
| When one hits a rate limit or quota, it is cooled down and the next one is
| tried, so free tiers can be stacked.
|
| Free model IDs change often: override them in .env rather than editing here.
| Use one account per provider; several accounts on one provider to dodge its
| limits breaks most providers' terms.
|
*/

return [

    'providers' => [
        'groq' => [
            'label' => 'Groq',
            'base_url' => 'https://api.groq.com/openai/v1',
            'key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
            'json_mode' => true,
        ],
        'gemini' => [
            'label' => 'Google Gemini',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-flash-latest'),
            'json_mode' => true,
        ],
        'openrouter' => [
            'label' => 'OpenRouter',
            'base_url' => 'https://openrouter.ai/api/v1',
            'key' => env('OPENROUTER_API_KEY'),
            // "openrouter/free" routes to whichever free model is live; keeps it at $0.
            'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
            'json_mode' => false,
            // Free models here can be slow and are capped at ~50 requests/day: backup only.
            'fallback' => true,
            'timeout' => 60,
        ],
        'mistral' => [
            'label' => 'Mistral',
            'base_url' => 'https://api.mistral.ai/v1',
            'key' => env('MISTRAL_API_KEY'),
            'model' => env('MISTRAL_MODEL', 'mistral-small-latest'),
            'json_mode' => true,
            // Its API now needs a paid subscription; kept as a backup in case you add one.
            'fallback' => true,
        ],
    ],

    // Order providers are tried in. Unknown names are ignored.
    'order' => array_values(array_filter(array_map('trim', explode(',', (string) env('AI_PROVIDER_ORDER', 'groq,gemini,openrouter,mistral'))))),

    // round_robin: spread calls across the primary providers to stretch every free quota.
    // failover: always start with the first provider, only move on when it fails.
    // Either way, providers marked 'fallback' are only tried after every primary one fails.
    'strategy' => env('AI_ROTATION', 'round_robin'),

    // How long a provider sits out after a failure, when it does not send Retry-After.
    'cooldown_seconds' => (int) env('AI_COOLDOWN_SECONDS', 60),
    // Longer cooldown for "out of credits / daily quota" style failures.
    'quota_cooldown_seconds' => (int) env('AI_QUOTA_COOLDOWN_SECONDS', 3600),

    // Seconds to wait for one reply (a provider's own 'timeout' overrides this).
    'timeout' => (int) env('AI_TIMEOUT', 90),
    'temperature' => 0.2,

    // Transcripts longer than this are condensed chunk by chunk first, which keeps
    // each request under free-tier tokens-per-minute limits.
    'max_direct_chars' => (int) env('AI_MAX_DIRECT_CHARS', 16000),
    'chunk_chars' => (int) env('AI_CHUNK_CHARS', 10000),

];
