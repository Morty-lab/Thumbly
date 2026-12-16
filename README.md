# Transcript App

A local tool: paste or upload a video transcript and get

1. **A written summary**: overview, main topic, key selling points, audience, tone, keywords.
2. **Library matches**: your own stored videos, ranked by topic relevance (65%) and title similarity (35%), each with thumbnail, sequence title, and an explanation.
3. **YouTube matches**: ranked by topic relevance (40%), similarity to the transcript (35%), and views (25%), each with thumbnail, title, link, channel, views, and an explanation.

Laravel 13 (API, background jobs, SQLite) + React 19 (Vite, Tailwind 4).

## Run it

```sh
composer install
npm install
cp .env.example .env        # first time only, then: php artisan key:generate
php artisan migrate
php artisan storage:link    # serves library thumbnails
composer dev                # web server + queue worker + Vite
```

Open http://localhost:8000. If port 8000 is taken, run the pieces yourself:
`php artisan serve --port=8010`, `php artisan queue:listen --tries=1 --timeout=0`, `npm run dev`.

The queue worker must be running: analyses run in the background and the page shows progress.

## Always on: http://localhost:5175

The app starts by itself at Windows login, hidden, the same way Work Kanban does on 5174:

- `TranscriptApp.vbs` in the Startup folder (`%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup`) runs `start-hidden.ps1`.
- `start-hidden.ps1` rebuilds the front end if sources changed, runs pending migrations, then serves the app on port 5175 and runs the queue worker. Every 15 s it restarts whichever one stopped.
- `.\stop.ps1` stops it; `.\start.ps1` starts it again without logging out.
- Logs: `storage/logs/serve.log`, `worker.log`, `build.log`, `laravel.log`.
- After editing `.env`, run `.\stop.ps1; .\start.ps1` so the server and worker reload it.
- To remove the autostart, delete `TranscriptApp.vbs` from the Startup folder.

For development with hot reload, run `npm run dev` alongside it (the always-on server uses Vite's dev assets while it runs).

## Keys (all free tiers)

Add to `.env`, then restart `composer dev`. The Settings page shows what is configured.

| Key | Where | Notes |
| --- | --- | --- |
| `GROQ_API_KEY` | https://console.groq.com/keys | Fast; strict tokens-per-minute limits |
| `GEMINI_API_KEY` | https://aistudio.google.com/apikey | Free-tier prompts may be used by Google to improve products |
| `OPENROUTER_API_KEY` | https://openrouter.ai/settings/keys | Uses the `openrouter/free` router (free models only) |
| `MISTRAL_API_KEY` | https://console.mistral.ai/api-keys | Optional |
| `YOUTUBE_API_KEY` | Google Cloud Console, YouTube Data API v3 | 10,000 units/day; one analysis uses about 301 |

One key is enough to run. With several, calls take turns (`AI_ROTATION=round_robin`) and a provider that hits a rate limit or quota rests while the next one takes over. Use one account per provider. Free model IDs change; override them with `GROQ_MODEL`, `GEMINI_MODEL`, `OPENROUTER_MODEL`, `MISTRAL_MODEL`.

## How ranking works

- **Library**: a word-overlap pre-filter picks the 15 closest videos, then the AI scores topic relevance and writes the explanation. Title similarity is computed locally. Library videos are AI-tagged (topic, keywords, summary) when saved.
- **YouTube**: the AI writes three search queries; results are fetched with view counts; the AI scores relevance and similarity; views are scored on a log scale.
- If every AI provider is unavailable during matching, results fall back to word-overlap estimates and are labelled as such.
- Weights and limits: `config/matching.php`. Provider settings: `config/ai.php`.

## Code map

- `app/Services/Ai/AiClient.php`: provider rotation, cooldowns, JSON parsing
- `app/Services/Analysis/`: summary, library indexer, local and YouTube matchers
- `app/Jobs/RunAnalysis.php`: the pipeline, saved step by step
- `app/Http/Controllers/Api/`: JSON API used by the React app
- `resources/js/`: React app (pages, listing components)
- `PRODUCT.md`: product context for design work (Impeccable)

## Tests

```sh
php artisan test
```

AI providers and YouTube are faked in tests; no keys needed.
