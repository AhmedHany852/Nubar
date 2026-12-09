<?php

namespace App\Console\Commands;

use App\Models\StoredFile;
use App\Services\SearchIndexer;
use Illuminate\Console\Command;

/**
 * Re-indexes stored files for normalized fuzzy and per-page content search.
 */
class ReindexFiles extends Command
{
    protected $signature = 'dms:reindex {--all : Re-extract text and rebuild normalized index for all files}';
    protected $description = 'Extract document text and populate normalized search index fields';

    public function handle(SearchIndexer $indexer): int
    {
        $query = StoredFile::query();
        if (!$this->option('all')) {
            $query->where(function ($q) {
                $q->whereNull('normalized_name')
                    ->orWhereNull('normalized_content');
            });
        }

        $count = 0;
        $query->chunkById(100, function ($files) use ($indexer, &$count) {
            foreach ($files as $file) {
                $indexer->indexFile($file, true);
                $count++;
            }
        });

        $this->info("Indexed {$count} files.");
        return self::SUCCESS;
    }
}
