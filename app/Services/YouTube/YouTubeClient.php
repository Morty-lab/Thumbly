<?php

namespace App\Services\YouTube;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Minimal YouTube Data API v3 client: search (100 units) and video details (1 unit). */
class YouTubeClient
{
    public function configured(): bool
    {
        return filled(config('services.youtube.key'));
    }

    /** @return list<string> video IDs */
    public function search(string $query, int $max = 15): array
    {
        $response = $this->get('search', array_filter([
            'part' => 'snippet',
            'type' => 'video',
            'q' => $query,
            'maxResults' => min(50, $max),
            'relevanceLanguage' => config('matching.youtube.language'),
            'regionCode' => config('matching.youtube.region'),
            'safeSearch' => 'moderate',
        ]));

        return collect($response->json('items', []))
            ->pluck('id.videoId')
            ->filter()
            ->values()
            ->all();
    }

    /** @return list<array> details for the given IDs, in the order YouTube returns them */
    public function videos(array $ids): array
    {
        return collect($ids)->unique()->chunk(50)->flatMap(function ($chunk) {
            $response = $this->get('videos', [
                'part' => 'snippet,statistics',
                'id' => $chunk->implode(','),
                'maxResults' => 50,
            ]);

            return collect($response->json('items', []))->map(fn (array $item) => [
                'video_id' => $item['id'],
                'title' => $item['snippet']['title'] ?? '',
                'channel' => $item['snippet']['channelTitle'] ?? '',
                'channel_id' => $item['snippet']['channelId'] ?? null,
                'description' => $item['snippet']['description'] ?? '',
                'published_at' => $item['snippet']['publishedAt'] ?? null,
                'thumbnail_url' => $item['snippet']['thumbnails']['high']['url']
                    ?? $item['snippet']['thumbnails']['medium']['url']
                    ?? $item['snippet']['thumbnails']['default']['url']
                    ?? null,
                'views' => (int) ($item['statistics']['viewCount'] ?? 0),
            ]);
        })->values()->all();
    }

    private function get(string $endpoint, array $params): Response
    {
        if (! $this->configured()) {
            throw new YouTubeException('YOUTUBE_API_KEY is not set in .env.');
        }

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(rtrim(config('services.youtube.base_url'), '/').'/'.$endpoint, $params + ['key' => config('services.youtube.key')]);
        } catch (ConnectionException $e) {
            throw new YouTubeException('Could not reach YouTube: '.$e->getMessage());
        }

        if ($response->failed()) {
            $reason = $response->json('error.errors.0.reason');
            $message = $response->json('error.message') ?? 'HTTP '.$response->status();

            throw new YouTubeException(match ($reason) {
                'quotaExceeded', 'dailyLimitExceeded' => 'YouTube daily quota is used up (it resets at midnight Pacific time).',
                'keyInvalid' => 'YOUTUBE_API_KEY is invalid.',
                default => 'YouTube API error: '.strip_tags($message),
            });
        }

        return $response;
    }
}
