<?php

namespace App\Services;

use ZipArchive;

/**
 * استخراج النص من الملفات للبحث في المحتوى.
 * docx / xlsx / pptx بدون أي مكتبة (ZipArchive)، و PDF عن طريق smalot/pdfparser.
 * ملاحظة: الـ PDF الممسوح ضوئياً (صور) محتاج OCR وده مش مدعوم هنا.
 */
class TextExtractor
{
    private const MAX_CHARS = 1_000_000;
    private const MAX_ENTRY_BYTES = 8_000_000;   // حماية من zip bombs

    public function extract(string $absolutePath, ?string $extension): ?string
    {
        if (!is_file($absolutePath)) {
            return null;
        }

        try {
            $text = match (strtolower((string) $extension)) {
                'txt', 'csv' => (string) @file_get_contents($absolutePath, false, null, 0, self::MAX_ENTRY_BYTES),
                'docx'       => $this->fromZip($absolutePath, fn ($n) => $n === 'word/document.xml'),
                'pptx'       => $this->fromZip($absolutePath, fn ($n) => (bool) preg_match('#^ppt/slides/slide\d+\.xml$#', $n)),
                'xlsx'       => $this->fromZip($absolutePath, fn ($n) => $n === 'xl/sharedStrings.xml'),
                'pdf'        => $this->fromPdf($absolutePath),
                default      => null,
            };
        } catch (\Throwable $e) {
            report($e);
            return null;
        }

        if ($text === null) {
            return null;
        }

        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1256, ISO-8859-1');
        }

        $text = trim(preg_replace('/[ \t]+/u', ' ', preg_replace('/\R{2,}/u', "\n", $text)));

        return mb_substr($text, 0, self::MAX_CHARS) ?: null;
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
        $xml = preg_replace('#</(?:w:p|a:p|si|row)>#', "\n", $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function fromPdf(string $path): ?string
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            return null;
        }

        return (new \Smalot\PdfParser\Parser())->parseFile($path)->getText();
    }
}
