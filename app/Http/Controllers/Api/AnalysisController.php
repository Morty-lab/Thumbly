<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RunAnalysis;
use App\Models\Analysis;
use App\Services\Transcripts\TranscriptInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class AnalysisController extends Controller
{
    public function index(): JsonResponse
    {
        $analyses = Analysis::query()
            ->latest()
            ->limit(100)
            ->get(['id', 'title', 'source_name', 'status', 'summary', 'local_results', 'youtube_results', 'created_at']);

        return response()->json($analyses->map(fn (Analysis $a) => [
            'id' => $a->id,
            'title' => $a->title,
            'source_name' => $a->source_name,
            'status' => $a->status,
            'main_topic' => $a->summary['main_topic'] ?? null,
            'local_count' => count($a->local_results ?? []),
            'youtube_count' => count($a->youtube_results ?? []),
            'created_at' => $a->created_at?->toIso8601String(),
        ]));
    }

    public function store(Request $request, TranscriptInput $input): JsonResponse
    {
        $request->validate(['title' => ['nullable', 'string', 'max:160']]);

        $transcript = $input->read($request) ?? throw ValidationException::withMessages([
            'transcript' => 'Paste a transcript or upload a transcript file.',
        ]);

        $analysis = Analysis::create([
            'title' => $request->string('title')->trim()->value() ?: null,
            'source_name' => $transcript['filename'],
            'transcript' => $transcript['text'],
            'steps' => Analysis::pendingSteps(),
        ]);

        RunAnalysis::dispatch($analysis);

        return response()->json($this->present($analysis->fresh()), 201);
    }

    public function show(Analysis $analysis): JsonResponse
    {
        return response()->json($this->present($analysis));
    }

    public function retry(Analysis $analysis): JsonResponse
    {
        if (in_array($analysis->status, ['queued', 'processing'], true)) {
            return response()->json(['message' => 'This analysis is still running.'], 409);
        }

        $analysis->fill([
            'status' => 'queued',
            'steps' => Analysis::pendingSteps(),
            'summary' => null,
            'local_results' => null,
            'youtube_results' => null,
            'error' => null,
            'completed_at' => null,
        ])->save();

        RunAnalysis::dispatch($analysis);

        return response()->json($this->present($analysis->fresh()));
    }

    public function destroy(Analysis $analysis): Response
    {
        $analysis->delete();

        return response()->noContent();
    }

    private function present(Analysis $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'source_name' => $a->source_name,
            'status' => $a->status,
            'steps' => $a->steps ?? Analysis::pendingSteps(),
            'summary' => $a->summary,
            'local_results' => $a->local_results ?? [],
            'youtube_results' => $a->youtube_results ?? [],
            'error' => $a->error,
            'transcript' => $a->transcript,
            'transcript_chars' => mb_strlen($a->transcript),
            'created_at' => $a->created_at?->toIso8601String(),
            'completed_at' => $a->completed_at?->toIso8601String(),
        ];
    }
}
