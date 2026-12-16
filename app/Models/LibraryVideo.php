<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'sequence_title', 'thumbnail_path', 'transcript', 'topic', 'keywords', 'summary', 'index_status', 'index_error'])]
class LibraryVideo extends Model
{
    protected function casts(): array
    {
        return [
            'keywords' => 'array',
        ];
    }

    /** Relative URL so it works whatever host/port the app is served on. */
    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path ? '/storage/'.ltrim($this->thumbnail_path, '/') : null;
    }
}
