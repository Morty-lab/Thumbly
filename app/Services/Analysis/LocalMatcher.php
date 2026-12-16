<?php

namespace App\Services\Analysis;

use App\Models\LibraryVideo;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiUnavailableException;
use App\Services\Matching\TextSimilarity;
use App\Services\Transcripts\TextChunker;
use Illuminate\Support\Collection;

/**
 * Ranks the local video library against an analysed transcript by topic
 * relevance (AI-scored) and title similarity (lexical).
 *
 * A lexical pre-filter picks the candidates so the AI only scores a handful,
 * which keeps each request inside free-tier limits however big the library grows.
 */
class LocalMatcher
{
    public function __construct(private AiClient $ai) {}

    /** @return array{results: list<array>, provider: ?string, degraded: bool, note: ?string} */
    public function match(array $summary): array
    {
        $videos = LibraryVideo::all();

        if ($videos->isEmpty()) {
            return ['results' => [], 'provider' => null, 'degraded' => false, 'note' => 'The library is empty. Add videos on the Library page to get local matches.'];
        }

        $candidates = $this->preFilter($videos, $summary);
        $provider = null;
        $degraded = false;

        try {
            $result = $this->ai->json(
                'You judge how relevant library videos are to a new video transcript. Be strict and honest: unrelated videos score low. Reply with one JSON object and nothing else.',
                $this->prompt($summary, $candidates),
            );
            $scores = AiScores::byIndex($result['data'], 'matches');
            $provider = $result['provider'];
        } catch (AiUnavailableException) {
            $scores = [];
            $degraded = true;
        }

        $weights = config('matching.local.weights');

        $results = $candidates->map(function (array $c, int $i) use ($scores, $weights, $degraded) {
            $ai = $scores[$i + 1] ?? null;
            $relevance = $ai ? AiScores::score($ai['topic_relevance'] ?? 0) : (int) min(100, round($c['lexical'] * 250));
            $explanation = $ai ? AiScores::text($ai['explanation'] ?? '') : '';

            if ($explanation === '') {
                $shared = implode(', ', $c['shared_terms']) ?: 'none';
                $explanation = 'Shared vocabulary: '.$shared.'.'.($degraded ? ' (AI scoring was unavailable; this is a word-overlap estimate.)' : '');
            }

            /** @var LibraryVideo $video */
            $video = $c['video'];

            return [
                'library_video_id' => $video->id,
                'title' => $video->title,
                'sequence_title' => $video->sequence_title,
                'thumbnail_url' => $video->thumbnailUrl(),
                'topic' => $video->topic,
                'topic_relevance' => $relevance,
                'title_similarity' => $c['title_similarity'],
                'score' => (int) round($weights['topic_relevance'] * $relevance + $weights['title_similarity'] * $c['title_similarity']),
                'explanation' => $explanation,
            ];
        })
            ->filter(fn ($r) => $r['topic_relevance'] >= config('matching.local.min_relevance'))
            ->sortByDesc('score')
            ->take(config('matching.local.max_results'))
            ->values()
            ->all();

        return [
            'results' => $results,
            'provider' => $provider,
            'degraded' => $degraded,
            'note' => $results === [] ? 'Nothing in the library is relevant enough to list.' : null,
        ];
    }

    /** @return Collection<int, array> */
    private function preFilter(Collection $videos, array $summary): Collection
    {
        $query = TextSimilarity::terms(implode(' ', [
            $summary['title'], $summary['main_topic'], $summary['main_topic'],
            implode(' ', $summary['subtopics']), implode(' ', $summary['keywords']), $summary['overview'],
        ]));
        $titleReference = implode(' ', [$summary['title'], $summary['main_topic'], implode(' ', $summary['keywords'])]);

        $documents = $videos->mapWithKeys(fn (LibraryVideo $v) => [$v->id => TextSimilarity::terms(implode(' ', [
            $v->title, $v->title, $v->sequence_title, $v->topic, implode(' ', $v->keywords ?? []), $v->summary,
            TextChunker::excerpt($v->transcript, 4000),
        ]))]);
        $idf = TextSimilarity::idf([...$documents->values()->all(), $query]);

        return $videos
            ->map(function (LibraryVideo $v) use ($documents, $query, $idf, $titleReference) {
                $lexical = TextSimilarity::cosine($query, $documents[$v->id], $idf);
                $titleSimilarity = max(
                    TextSimilarity::titleScore($v->title, $titleReference),
                    $v->sequence_title ? TextSimilarity::titleScore($v->sequence_title, $titleReference) : 0,
                );

                return [
                    'video' => $v,
                    'lexical' => $lexical,
                    'title_similarity' => $titleSimilarity,
                    'shared_terms' => TextSimilarity::sharedTerms($documents[$v->id], $query),
                    'rank' => 0.7 * $lexical + 0.3 * $titleSimilarity / 100,
                ];
            })
            ->sortByDesc('rank')
            ->take(config('matching.local.candidates'))
            ->values();
    }

    private function prompt(array $summary, Collection $candidates): string
    {
        $transcript = json_encode([
            'title' => $summary['title'],
            'main_topic' => $summary['main_topic'],
            'overview' => $summary['overview'],
            'keywords' => $summary['keywords'],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $list = $candidates->map(fn (array $c, int $i) => [
            'n' => $i + 1,
            'title' => $c['video']->title,
            'sequence_title' => $c['video']->sequence_title,
            'topic' => $c['video']->topic,
            'about' => $c['video']->summary ?: TextChunker::excerpt($c['video']->transcript, 500),
        ])->all();
        $list = json_encode($list, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
            NEW TRANSCRIPT (analysed):
            {$transcript}

            LIBRARY VIDEOS:
            {$list}

            For every library video, score its topic relevance to the new transcript from 0 (unrelated) to 100 (same topic and angle),
            and explain in 1-2 sentences what it shares with the transcript or how it differs.

            Return JSON: {"matches": [{"n": 1, "topic_relevance": 0, "explanation": "..."}]}
            Include every video, using its "n".
            PROMPT;
    }
}
