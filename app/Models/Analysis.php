<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'source_name', 'transcript', 'status', 'steps', 'summary', 'local_results', 'youtube_results', 'error', 'completed_at'])]
class Analysis extends Model
{
    public const STEPS = ['summary', 'local', 'youtube'];

    protected $attributes = [
        'status' => 'queued',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'summary' => 'array',
            'local_results' => 'array',
            'youtube_results' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    /** Fresh per-step state for a new or retried run. */
    public static function pendingSteps(): array
    {
        return array_fill_keys(self::STEPS, ['status' => 'pending', 'error' => null, 'provider' => null]);
    }

    public function markStep(string $step, string $status, array $extra = []): void
    {
        $steps = $this->steps ?? self::pendingSteps();
        $steps[$step] = array_merge($steps[$step] ?? [], ['status' => $status], $extra);
        $this->steps = $steps;
        $this->save();
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'failed'], true);
    }
}
