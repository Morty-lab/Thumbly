<?php

namespace App\Services\Transcripts;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Reads a transcript from either a pasted text field or an uploaded file. */
class TranscriptInput
{
    public const MIN_CHARS = 40;

    public function __construct(private TranscriptParser $parser) {}

    /**
     * @return array{text: string, filename: ?string}|null  null when neither field was sent
     *
     * @throws ValidationException
     */
    public function read(Request $request, string $textField = 'transcript', string $fileField = 'transcript_file'): ?array
    {
        $request->validate([
            $textField => ['nullable', 'string', 'max:2000000'],
            $fileField => ['nullable', 'file', 'max:10240'], // KB
        ]);

        if ($file = $request->file($fileField)) {
            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, TranscriptParser::EXTENSIONS, true)) {
                throw ValidationException::withMessages([
                    $fileField => 'Upload a .txt, .md, .srt or .vtt file.',
                ]);
            }

            $text = $this->parser->parse((string) file_get_contents($file->getRealPath()), $extension);
            $filename = $file->getClientOriginalName();
            $field = $fileField;
        } elseif ($request->filled($textField)) {
            $text = $this->parser->parse((string) $request->input($textField));
            $filename = null;
            $field = $textField;
        } else {
            return null;
        }

        if (mb_strlen($text) < self::MIN_CHARS) {
            throw ValidationException::withMessages([
                $field => 'That transcript is too short to analyse (under '.self::MIN_CHARS.' characters of text).',
            ]);
        }

        return ['text' => $text, 'filename' => $filename];
    }
}
