<?php

namespace App\Services;

use ZipArchive;

/**
 * Extracts searchable plain text and per-page PDF text from uploaded office and text documents.
 */
class TextExtractor
{
    private const MAX_CHARS = 1_000_000;
    private const MAX_ENTRY_BYTES = 8_000_000;

    public function extract(string $absolutePath, ?string $extension): ?string
    {
        $res = $this->extractDetailed($absolutePath, $extension);
        return $res['text'];
    }

    /**
     * Extract full plain text and optional per-page breakdown for PDFs.
     *
     * @return array{text: ?string, pages: ?array}
     */
    public function extractDetailed(string $absolutePath, ?string $extension): array
    {
        if (!is_file($absolutePath)) {
            return ['text' => null, 'pages' => null];
        }

        $pages = null;

        try {
            $ext = strtolower((string) $extension);
            if ($ext === 'pdf') {
                [$text, $pages] = $this->fromPdfDetailed($absolutePath);
            } else {
                $text = match ($ext) {
                    'txt', 'csv' => (string) @file_get_contents($absolutePath, false, null, 0, self::MAX_ENTRY_BYTES),
                    'docx'       => $this->fromZip($absolutePath, fn ($n) => $n === 'word/document.xml'),
                    'pptx'       => $this->fromZip($absolutePath, fn ($n) => (bool) preg_match('#^ppt/slides/slide\d+\.xml$#', $n)),
                    'xlsx'       => $this->fromZip($absolutePath, fn ($n) => $n === 'xl/sharedStrings.xml' || (bool) preg_match('#^xl/worksheets/sheet\d+\.xml$#', $n)),
                    'xls', 'doc' => $this->fromLegacyBinary($absolutePath),
                    default      => null,
                };
            }
        } catch (\Throwable $e) {
            report($e);
            return ['text' => null, 'pages' => null];
        }

        if ($text === null) {
            return ['text' => null, 'pages' => null];
        }

        $text = $this->cleanText($text);
        return [
            'text'  => $text !== '' ? mb_substr($text, 0, self::MAX_CHARS) : null,
            'pages' => $pages,
        ];
    }

    private function cleanText(string $text): string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1256, ISO-8859-1');
        }

        return trim((string) preg_replace('/[ \t]+/u', ' ', preg_replace('/\R{2,}/u', "\n", $text)));
    }

    private function fromZip(string $path, callable $match): ?string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }

        $chunks = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($match($name)) {
                $xml = $zip->getFromIndex($i, self::MAX_ENTRY_BYTES);
                if ($xml !== false) {
                    $chunks[] = $this->xmlToText($xml);
                }
            }
        }
        $zip->close();

        return $chunks ? implode("\n", $chunks) : null;
    }

    private function xmlToText(string $xml): string
    {
        $xml = preg_replace('#</(?:w:p|a:p|si|row|t)>#', ' ', $xml);
        $xml = preg_replace('#</(?:tr|p)>#', "\n", $xml);
        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function fromPdfDetailed(string $path): array
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            return [null, null];
        }

        $pdf = (new \Smalot\PdfParser\Parser())->parseFile($path);
        $pagesOut = [];
        $fullChunks = [];

        foreach ($pdf->getPages() as $idx => $page) {
            $pageText = $this->cleanText((string) $page->getText());
            if ($pageText !== '') {
                $pagesOut[] = [
                    'page' => $idx + 1,
                    'text' => mb_substr($pageText, 0, 50_000),
                ];
                $fullChunks[] = $pageText;
            }
        }

        $full = $fullChunks ? implode("\n", $fullChunks) : (string) $pdf->getText();
        return [$full, $pagesOut ?: null];
    }

    private function fromLegacyBinary(string $path): ?string
    {
        $raw = @file_get_contents($path, false, null, 0, self::MAX_ENTRY_BYTES);
        if ($raw === false || $raw === '') {
            return null;
        }

        if (str_contains($raw, '<html') || str_contains($raw, '<table') || str_contains($raw, '<Workbook')) {
            return html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        preg_match_all('/[\p{Arabic}\p{Latin}0-9\s\.\,\-\/]{4,}/u', $raw, $m);
        return $m[0] ? implode(' ', $m[0]) : null;
    }
}
