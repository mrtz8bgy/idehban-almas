<?php

namespace App\AI\Knowledge;

use App\AI\Exceptions\AiException;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;
use ZipArchive;

/** استخراج متن از PDF (smalot/pdfparser)، DOCX (ZipArchive + XML) و TXT */
class TextExtractor
{
    public function extract(string $absolutePath, string $type): string
    {
        try {
            $text = match ($type) {
                'pdf' => (new PdfParser)->parseFile($absolutePath)->getText(),
                'docx' => $this->docx($absolutePath),
                'txt' => $this->txt($absolutePath),
                default => throw new \InvalidArgumentException('Unsupported type'),
            };
        } catch (AiException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw AiException::make('file_processing', previous: $e, technical: $e->getMessage());
        }

        $text = $this->clean($text);
        if (mb_strlen($text) < 20) {
            throw AiException::make('file_processing', technical: 'No extractable text (scanned PDF or empty file).');
        }

        return $text;
    }

    protected function docx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Invalid DOCX archive');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new \RuntimeException('document.xml not found');
        }

        // پاراگراف و شکست خط → خط جدید؛ سپس حذف تگ‌ها (بدون بارگذاری موجودیت‌های خارجی XML)
        // (تگ‌ها دست‌نخورده می‌مانند؛ نسخه قبلی `<w:p>` را به `<w:p ` بدون `>` تبدیل می‌کرد و strip_tags کل متن را حذف می‌کرد)
        $xml = preg_replace(['/<\/w:p>/', '/<w:br\b[^>]*>/', '/<w:cr\b[^>]*>/', '/<w:tab\b[^>]*>/'], ["</w:p>\n", "\n", "\n", "\t"], $xml) ?? $xml;

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    protected function txt(string $path): string
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256');
        }

        return $raw;
    }

    public function clean(string $text): string
    {
        $text = str_replace("\r\n", "\n", $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? $text;
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
