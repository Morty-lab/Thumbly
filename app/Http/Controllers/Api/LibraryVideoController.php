<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\IndexLibraryVideo;
use App\Models\LibraryVideo;
use App\Services\Transcripts\TextChunker;
use App\Services\Transcripts\TranscriptInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LibraryVideoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $videos = LibraryVideo::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('sequence_title', 'like', "%{$search}%")
                ->orWhere('topic', 'like', "%{$search}%")))
            ->latest()
            ->get();

        return response()->json($videos->map(fn (LibraryVideo $v) => $this->present($v, full: false)));
    }

    public function store(Request $request, TranscriptInput $input): JsonResponse
    {
        $data = $this->validateFields($request);

        $transcript = $input->read($request) ?? throw ValidationException::withMessages([
            'transcript' => 'Paste the video transcript or upload a transcript file.',
        ]);

        $video = LibraryVideo::create([
            'title' => $data['title'],
            'sequence_title' => $data['sequence_title'] ?? null,
            'transcript' => $transcript['text'],
            'thumbnail_path' => $request->file('thumbnail')?->store('thumbnails', 'public'),
        ]);

        IndexLibraryVideo::dispatch($video);

        return response()->json($this->present($video->fresh()), 201);
    }

    public function show(LibraryVideo $video): JsonResponse
    {
        return response()->json($this->present($video));
    }

    /** Sent as POST (multipart forms cannot PUT files reliably). */
    public function update(Request $request, LibraryVideo $video, TranscriptInput $input): JsonResponse
    {
        $data = $this->validateFields($request);
        $transcript = $input->read($request);

        $video->fill([
            'title' => $data['title'],
            'sequence_title' => $data['sequence_title'] ?? null,
        ]);

        if ($transcript) {
            $video->transcript = $transcript['text'];
        }

        if ($request->hasFile('thumbnail') || $request->boolean('remove_thumbnail')) {
            if ($video->thumbnail_path) {
                Storage::disk('public')->delete($video->thumbnail_path);
            }
            $video->thumbnail_path = $request->file('thumbnail')?->store('thumbnails', 'public');
        }

        $reindex = $video->isDirty(['title', 'sequence_title', 'transcript']);
        if ($reindex) {
            $video->index_status = 'pending';
        }
        $video->save();

        if ($reindex) {
            IndexLibraryVideo::dispatch($video);
        }

        return response()->json($this->present($video->fresh()));
    }

    public function reindex(LibraryVideo $video): JsonResponse
    {
        $video->fill(['index_status' => 'pending', 'index_error' => null])->save();
        IndexLibraryVideo::dispatch($video);

        return response()->json($this->present($video->fresh()));
    }

    public function destroy(LibraryVideo $video): Response
    {
        if ($video->thumbnail_path) {
            Storage::disk('public')->delete($video->thumbnail_path);
        }
        $video->delete();

        return response()->noContent();
    }

    private function validateFields(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'sequence_title' => ['nullable', 'string', 'max:200'],
            'thumbnail' => ['nullable', 'image', 'max:5120'],
            'remove_thumbnail' => ['nullable', 'boolean'],
        ]);
    }

    private function present(LibraryVideo $v, bool $full = true): array
    {
        return [
            'id' => $v->id,
            'title' => $v->title,
            'sequence_title' => $v->sequence_title,
            'thumbnail_url' => $v->thumbnailUrl(),
            'topic' => $v->topic,
            'keywords' => $v->keywords ?? [],
            'summary' => $v->summary,
            'index_status' => $v->index_status,
            'index_error' => $v->index_error,
            'transcript_chars' => mb_strlen($v->transcript),
            'transcript' => $full ? $v->transcript : null,
            'excerpt' => $full ? null : TextChunker::excerpt($v->transcript, 240),
            'created_at' => $v->created_at?->toIso8601String(),
            'updated_at' => $v->updated_at?->toIso8601String(),
        ];
    }
}
