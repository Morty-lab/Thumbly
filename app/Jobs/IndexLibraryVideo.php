<?php

namespace App\Jobs;

use App\Models\LibraryVideo;
use App\Services\Analysis\LibraryIndexer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class IndexLibraryVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public LibraryVideo $video) {}

    public function handle(LibraryIndexer $indexer): void
    {
        try {
            $indexer->index($this->video);
        } catch (Throwable $e) {
            // Matching still works without an index (it falls back to the transcript),
            // so record the problem instead of failing loudly.
            $this->video->fill(['index_status' => 'failed', 'index_error' => Str::limit($e->getMessage(), 1000)])->save();
        }
    }
}
