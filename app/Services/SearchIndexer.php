<?php

namespace App\Services;

use App\Models\StoredFile;
use Illuminate\Support\Facades\Storage;

/**
 * Extracts and normalizes file metadata and contents into searchable index columns.
 */
class SearchIndexer
{
    public function __construct(
        private readonly TextExtractor $extractor,
        private readonly TextNormalizer $normalizer
    ) {}

    public function indexFile(StoredFile $file, bool $extractContent = true): void
    {
        $nameEn = trim((string) ($file->name_en ?? ''));
        $normalizedName = $this->normalizer->normalize(
            trim(pathinfo((string) $file->name, PATHINFO_FILENAME) . ' ' . $file->name . ' ' . pathinfo($nameEn, PATHINFO_FILENAME) . ' ' . $nameEn)
        );

        $contentText = $file->content_text;
        $pageTexts = $file->page_texts;

        if ($extractContent && in_array(strtolower((string) $file->extension), ['pdf', 'docx', 'xlsx', 'xls', 'doc', 'pptx', 'txt', 'csv'], true)) {
            $path = Storage::disk('local')->path($file->path);
            $extracted = $this->extractor->extractDetailed($path, $file->extension);
            if ($extracted['text'] !== null) {
                $contentText = $extracted['text'];
            }
            if ($extracted['pages'] !== null) {
                $pageTexts = $extracted['pages'];
            }
        }

        $normalizedContent = $contentText ? $this->normalizer->normalize($contentText) : null;

        $file->forceFill([
            'normalized_name'    => $normalizedName,
            'content_text'       => $contentText,
            'normalized_content' => $normalizedContent,
            'page_texts'         => $pageTexts,
        ])->saveQuietly();
    }
}
