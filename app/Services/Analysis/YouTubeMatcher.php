<?php

namespace App\Services\Analysis;

use App\Services\Ai\AiClient;
use App\Services\Ai\AiUnavailableException;
use App\Services\Matching\TextSimilarity;
use App\Services\YouTube\YouTubeClient;
use Illuminate\Support\Collection;

/**
 * Finds YouTube videos on the transcript's topic and ranks them by view count,
 * topic relevance, and similarity to the transcript.
 */
class YouTubeMatcher
{
    public function __construct(private AiClient $ai, private YouTubeClient $youtube) {}

    /** @return array{results: list<array>, provider: ?string, degraded: bool, note: ?string, queries: list<string>} */
    public function match(array $summary): array
    {
        $config = config('matching.youtube');
        $queries = array_slice($summary['youtube_queries'] ?: [$summary['main_topic']], 0, $config['queries']);

        $ids = collect($queries)
            ->flatMap(fn (string $q) => $this->youtube->search($q, $config['results_per_query']))
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return ['results' => [], 'provider' => null, 'degraded' => false, 'note' => 'YouTube returned no videos for these searches.', 'queries' => $queries];
        }

        $candidates = $this->preFilter(collect($this->youtube->videos($ids)), $summary, $config['candidates']);
        $provider = null;
        $degraded = false;

        try {
            $result = $this->ai->json(
                'You judge how well YouTube videos match a transcript. Be strict and honest: off-topic videos score low. Reply with one JSON object and nothing else.',
                $this->prompt($summary, $candidates),
            );
            $scores = AiScores::byIndex($result['data'], 'videos');
            $provider = $result['provider'];
        } catch (AiUnavailableException) {
            $scores = [];
            $degraded = true;
        }

        $weights = $config['weights'];

        $results = $candidates->map(function (array $c, int $i) use ($scores, $weights, $degraded) {
            $ai = $scores[$i + 1] ?? null;
            $fallback = (int) min(100, round($c['lexical'] * 250));
            $relevance = $ai ? AiScores::score($ai['topic_relevance'] ?? 0) : $fallback;
            $similarity = $ai ? AiScores::score($ai['transcript_similarity'] ?? 0) : $fallback;
            $explanation = $ai ? AiScores::text($ai['explanation'] ?? '') : '';

            if ($explanation === '') {
                $shared = implode(', ', $c['shared_terms']) ?: 'none';
                $explanation = 'Shared vocabulary: '.$shared.'.'.($degraded ? ' (AI scoring was unavailable; this is a word-overlap estimate.)' : '');
            }

            $video = $c['video'];

            return [
                'video_id' => $video['video_id'],
                'url' => 'https://www.youtube.com/watch?v='.$video['video_id'],
                'title' => html_entity_decode($video['title'], ENT_QUOTES | ENT_HTML5),
                'channel' => $video['channel'],
                'channel_url' => $video['channel_id'] ? 'https://www.youtube.com/channel/'.$video['channel_id'] : null,
                'views' => $video['views'],
                'published_at' => $video['published_at'],
                'thumbnail_url' => $video['thumbnail_url'],
                'topic_relevance' => $relevance,
                'transcript_similarity' => $similarity,
                'views_score' => $c['views_score'],
                'score' => (int) round(
                    $weights['topic_relevance'] * $relevance
                    + $weights['transcript_similarity'] * $similarity
                    + $weights['views'] * $c['views_score']
                ),
                'explanation' => $explanation,
            ];
        })
            ->filter(fn ($r) => $r['topic_relevance'] >= $config['min_relevance'])
            ->sortByDesc('score')
            ->take($config['max_results'])
            ->values()
            ->all();

        return [
            'results' => $results,
            'provider' => $provider,
            'degraded' => $degraded,
            'note' => $results === [] ? 'No YouTube video was relevant enough to list.' : null,
            'queries' => $queries,
        ];
    }

    private function preFilter(Collection $videos, array $summary, int $limit): Collection
    {
        $query = TextSimilarity::terms(implode(' ', [
            $summary['title'], $summary['main_topic'], $summary['main_topic'],
            implode(' ', $summary['subtopics']), implode(' ', $summary['keywords']),
        ]));

        // Views on a log scale relative to the most-viewed candidate, so one viral
        // video does not flatten everyone else to zero.
        $maxLog = log10(max(1, $videos->max('views')) + 1);

        return $videos
            ->map(function (array $video) use ($query, $maxLog) {
                $terms = TextSimilarity::terms($video['title'].' '.$video['title'].' '.mb_substr($video['description'], 0, 600));
                $lexical = TextSimilarity::cosine($query, $terms);
                $viewsScore = (int) round(100 * log10($video['views'] + 1) / $maxLog);

                return [
                    'video' => $video,
                    'lexical' => $lexical,
                    'views_score' => $viewsScore,
                    'shared_terms' => TextSimilarity::sharedTerms($terms, $query),
                    'rank' => 0.75 * $lexical + 0.25 * $viewsScore / 100,
                ];
            })
            ->sortByDesc('rank')
            ->take($limit)
            ->values();
    }

    private function prompt(array $summary, Collection $candidates): string
    {
        $transcript = json_encode([
            'main_topic' => $summary['main_topic'],
            'overview' => $summary['overview'],
            'key_selling_points' => $summary['key_selling_points'],
            'keywords' => $summary['keywords'],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $list = $candidates->map(fn (array $c, int $i) => [
            'n' => $i + 1,
            'title' => html_entity_decode($c['video']['title'], ENT_QUOTES | ENT_HTML5),
            'channel' => $c['video']['channel'],
            'description' => mb_substr($c['video']['description'], 0, 300),
        ])->all();
        $list = json_encode($list, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
            TRANSCRIPT (analysed):
            {$transcript}

            YOUTUBE VIDEOS:
            {$list}

            For every video give:
            - "topic_relevance": 0-100, how closely its topic matches the transcript's main topic
            - "transcript_similarity": 0-100, how similar its content, angle and message are to the transcript itself
            - "explanation": 1-2 sentences on what it shares with the transcript or how it differs

            Return JSON: {"videos": [{"n": 1, "topic_relevance": 0, "transcript_similarity": 0, "explanation": "..."}]}
            Include every video, using its "n".
            PROMPT;
    }
}
