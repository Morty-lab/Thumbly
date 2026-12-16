<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LibraryVideo;
use App\Services\Ai\AiClient;
use App\Services\YouTube\YouTubeClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What the app is wired to, for the Settings page. Never exposes keys. */
class SystemController extends Controller
{
    public function status(AiClient $ai, YouTubeClient $youtube): JsonResponse
    {
        $queued = config('queue.default') === 'database' && Schema::hasTable('jobs')
            ? DB::table('jobs')->count()
            : null;

        return response()->json([
            'ai' => [
                'strategy' => config('ai.strategy'),
                'order' => config('ai.order'),
                'providers' => $ai->status(),
                'ready' => $ai->configuredProviders() !== [],
            ],
            'youtube' => [
                'configured' => $youtube->configured(),
                'language' => config('matching.youtube.language'),
                'region' => config('matching.youtube.region'),
            ],
            'library' => [
                'total' => LibraryVideo::count(),
                'indexed' => LibraryVideo::where('index_status', 'indexed')->count(),
                'failed' => LibraryVideo::where('index_status', 'failed')->count(),
            ],
            'queue' => [
                'connection' => config('queue.default'),
                'waiting_jobs' => $queued,
            ],
            'weights' => [
                'local' => config('matching.local.weights'),
                'youtube' => config('matching.youtube.weights'),
            ],
        ]);
    }
}
