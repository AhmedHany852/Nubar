<?php

namespace App\Jobs;

use App\Models\StoredFile;
use App\Services\TextExtractor;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * بيتنفذ بعد إرسال الرد للمستخدم (dispatchAfterResponse) فمش محتاج queue worker.
 * لو عاوز queue حقيقي: خليه implements ShouldQueue واستخدم dispatch() عادي.
 */
class ExtractFileText
{
    use Dispatchable, SerializesModels;

    public const SUPPORTED = ['pdf', 'docx', 'xlsx', 'pptx', 'txt', 'csv'];

    public function __construct(public StoredFile $file) {}

    public function handle(TextExtractor $extractor): void
    {
        $path = Storage::disk('local')->path($this->file->path);
        $text = $extractor->extract($path, $this->file->extension);

        if ($text !== null) {
            $this->file->forceFill(['content_text' => $text])->saveQuietly();
        }
    }
}
