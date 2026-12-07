<?php

namespace Tests\Feature\Ai;

use App\AI\Knowledge\TextExtractor;
use Tests\TestCase;
use ZipArchive;

/**
 * استخراج متن DOCX باید مستقل از نحوه نوشتن XML باشد:
 * python-docx / Google Docs / LibreOffice پاراگراف را بدون صفت (`<w:p>`) می‌نویسند و Word با صفت (`<w:p w:rsidR=…>`).
 * نسخه قبلی `<w:p>` را به `<w:p ` (بدون `>`) تبدیل می‌کرد و strip_tags کل متن را حذف می‌کرد → «No extractable text».
 */
class TextExtractorDocxTest extends TestCase
{
    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach ($this->tmp as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function docx(string $body): string
    {
        $path = tempnam(sys_get_temp_dir(), 'docx').'.docx';
        $this->tmp[] = $path;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
        $zip->close();

        return $path;
    }

    public function test_paragraphs_without_attributes_are_extracted(): void
    {
        $text = app(TextExtractor::class)->extract($this->docx(
            '<w:p><w:r><w:t>سیاست بازگشت وجه</w:t></w:r></w:p>'
            .'<w:p><w:pPr><w:jc w:val="right"/></w:pPr><w:r><w:t xml:space="preserve">کد سیاست: DOCXREFUND55 </w:t></w:r><w:r><w:t>&amp; R&amp;D</w:t></w:r></w:p>'
        ), 'docx');

        $this->assertStringContainsString('سیاست بازگشت وجه', $text);
        $this->assertStringContainsString('کد سیاست: DOCXREFUND55 & R&D', $text);
        $this->assertMatchesRegularExpression('/سیاست بازگشت وجه\s*\n\s*کد سیاست/u', $text, 'paragraphs must stay on separate lines');
    }

    public function test_word_style_attributes_breaks_and_tabs(): void
    {
        $text = app(TextExtractor::class)->extract($this->docx(
            '<w:p w:rsidR="00A1" w:rsidRDefault="00A1"><w:r><w:t>خط اول</w:t></w:r><w:r><w:br/><w:t>خط دوم</w:t><w:tab/><w:t>ستون</w:t></w:r></w:p>'
            .'<w:p w:rsidR="00B2"><w:r><w:t>پاراگراف دوم</w:t></w:r></w:p>'
        ), 'docx');

        $this->assertMatchesRegularExpression('/خط اول\s*\n\s*خط دوم[\t ]+ستون/u', $text);
        $this->assertStringContainsString('پاراگراف دوم', $text);
        // تگ‌های مشابه نام (w:pPr، w:proofErr) نباید متن را بشکنند یا باقی بمانند
        $this->assertStringNotContainsString('<', $text);
    }
}
