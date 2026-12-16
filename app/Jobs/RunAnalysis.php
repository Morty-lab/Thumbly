<?php

namespace App\Jobs;

use App\Models\Analysis;
use App\Services\Analysis\LocalMatcher;
use App\Services\Analysis\TranscriptAnalyzer;
use App\Services\Analysis\YouTubeMatcher;
use App\Services\YouTube\YouTubeClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * The full pipeline for one transcript: summary, then local and YouTube
 * matches. Each step saves as it finishes so the UI can show progress, and a
 * failing match step never throws away a finished summary.
 */
class RunAnalysis implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public Analysis $analysis) {}

    public function handle(TranscriptAnalyzer $analyzer, LocalMatcher $local, YouTubeMatcher $youtube, YouTubeClient $youtubeClient): void
    {
        $analysis = $this->analysis;
        $analysis->fill(['status' => 'processing', 'error' => null])->save();

        // 1. Summary. Both match steps depend on it.
        $analysis->markStep('summary', 'running');
        try {
            $result = $analyzer->analyze($analysis->transcript);
            $analysis->summary = $result['summary'];
            $analysis->title ??= $result['summary']['title'] ?: null;
            $analysis->markStep('summary', 'done', ['provider' => implode(', ', $result['providers']), 'error' => null]);
        } catch (Throwable $e) {
            $analysis->markStep('summary', 'failed', ['error' => $this->message($e)]);
            $analysis->markStep('local', 'skipped', ['error' => 'Needs the summary.']);
            $analysis->markStep('youtube', 'skipped', ['error' => 'Needs the summary.']);
            $analysis->fill(['status' => 'failed', 'error' => $this->message($e)])->save();

            return;
        }

        // 2. Local library.
        $analysis->markStep('local', 'running');
        try {
            $match = $local->match($analysis->summary);
            $analysis->local_results = $match['results'];
            $analysis->markStep('local', $match['degraded'] ? 'degraded' : 'done', [
                'provider' => $match['provider'],
                'note' => $match['note'],
                'error' => null,
            ]);
        } catch (Throwable $e) {
            $analysis->markStep('local', 'failed', ['error' => $this->message($e)]);
        }

        // 3. YouTube.
        if (! $youtubeClient->configured()) {
            $analysis->markStep('youtube', 'skipped', ['error' => 'Add YOUTUBE_API_KEY to .env to search YouTube.']);
        } else {
            $analysis->markStep('youtube', 'running');
            try {
                $match = $youtube->match($analysis->summary);
                $analysis->youtube_results = $match['results'];
                $analysis->markStep('youtube', $match['degraded'] ? 'degraded' : 'done', [
                    'provider' => $match['provider'],
                    'note' => $match['note'],
                    'queries' => $match['queries'],
                    'error' => null,
                ]);
            } catch (Throwable $e) {
                $analysis->markStep('youtube', 'failed', ['error' => $this->message($e)]);
            }
        }

        $analysis->fill(['status' => 'completed', 'completed_at' => now()])->save();
    }

    /** Called when the job itself dies (timeout, worker crash). */
    public function failed(?Throwable $e): void
    {
        $analysis = $this->analysis->fresh();
        if (! $analysis || $analysis->isFinished()) {
            return;
        }

        foreach ($analysis->steps ?? [] as $name => $step) {
            if (in_array($step['status'] ?? null, ['pending', 'running'], true)) {
                $analysis->markStep($name, 'failed', ['error' => 'The job stopped before this step finished.']);
            }
        }

        $analysis->fill(['status' => 'failed', 'error' => $e ? $this->message($e) : 'The job stopped unexpectedly.'])->save();
    }

    private function message(Throwable $e): string
    {
        return Str::limit($e->getMessage(), 1000);
    }
}
