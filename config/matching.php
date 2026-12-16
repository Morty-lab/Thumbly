<?php

/*
| Ranking weights. Each component is a 0-100 score; weights in a group should sum to 1.
*/

return [

    'local' => [
        'weights' => [
            'topic_relevance' => 0.65,
            'title_similarity' => 0.35,
        ],
        // How many lexical pre-filter candidates the AI scores in detail.
        'candidates' => (int) env('LOCAL_MATCH_CANDIDATES', 15),
        'max_results' => 10,
        // Results with AI topic relevance under this are dropped as noise.
        'min_relevance' => 15,
    ],

    'youtube' => [
        'weights' => [
            'topic_relevance' => 0.40,
            'transcript_similarity' => 0.35,
            'views' => 0.25,
        ],
        'queries' => 3,            // search.list costs 100 quota units each
        'results_per_query' => 15,
        'candidates' => 24,        // how many the AI scores in detail
        'max_results' => 10,
        'min_relevance' => 15,
        'region' => env('YOUTUBE_REGION'),
        'language' => env('YOUTUBE_LANGUAGE', 'en'),
    ],

];
