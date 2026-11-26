<?php

namespace App\Console\Commands;

use App\Jobs\ExtractFileText;
use App\Models\StoredFile;
use Illuminate\Console\Command;

class ReindexFiles extends Command
{
    protected $signature = 'dms:reindex {--all : إعادة استخراج النص لكل الملفات}';
    protected $description = 'استخراج نص الملفات اللي لسه ماتفهرستش (للبحث في المحتوى)';

    public function handle(): int
    {
        $query = StoredFile::whereIn('extension', ExtractFileText::SUPPORTED);
        if (!$this->option('all')) {
            $query->whereNull('content_text');
        }

        $count = 0;
        $query->each(function (StoredFile $file) use (&$count) {
            ExtractFileText::dispatchSync($file);
            $count++;
        });

        $this->info("تمت معالجة {$count} ملف.");
        return self::SUCCESS;
    }
}
