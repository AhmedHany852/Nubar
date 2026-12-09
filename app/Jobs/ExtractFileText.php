<?php

namespace App\Jobs;

use App\Models\StoredFile;
use App\Services\SearchIndexer;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Extracts and normalizes document contents immediately after HTTP response delivery.
 */
class ExtractFileText
{
    use Dispatchable, SerializesModels;

    public const SUPPORTED = ['pdf', 'docx', 'doc', 'xlsx', 'xls', 'pptx', 'txt', 'csv'];

    public function __construct(public StoredFile $file) {}

    public function handle(SearchIndexer $indexer): void
    {
        $indexer->indexFile($this->file, true);
    }
}
