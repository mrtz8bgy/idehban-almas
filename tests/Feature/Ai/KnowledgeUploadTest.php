<?php

namespace Tests\Feature\Ai;

use App\Models\Ai\AiKnowledgeDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * بارگذاری فایل در پایگاه دانش: پذیرش بر اساس محتوای واقعی (نه MIME حدسی) + رد فایل‌های جعلی.
 * رگرسیون: DOCX معتبری که ترتیب ورودی‌های ZIP آن با Word فرق دارد (مثل خروجی python-docx)
 * از طرف libmagic به‌صورت application/octet-stream شناخته و با قانون mimes رد می‌شد.
 */
class KnowledgeUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake(config('idehban-ai.knowledge.disk'));
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
    }

    /** DOCX کمینه با ترتیب «docProps قبل از word/» — همان چیدمانی که libmagic تشخیص نمی‌دهد */
    private function docx(string $text): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kb').'.docx';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"/>');
        $zip->addFromString('docProps/app.xml', '<?xml version="1.0" encoding="UTF-8"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>python-docx</Application></Properties>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($text).'</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        return $path;
    }

    private function upload(string $type, UploadedFile $file)
    {
        return $this->actingAs($this->admin)->from(route('admin.ai.knowledge.create'))->post(route('admin.ai.knowledge.store'), [
            'title' => 'سند '.$type, 'type' => $type, 'visibility' => 'public', 'is_active' => 1, 'file' => $file,
        ]);
    }

    public function test_valid_docx_with_non_word_zip_order_is_accepted_and_extracted(): void
    {
        $path = $this->docx('بازگشت وجه پلن میزبانی تا هفت روز ممکن است. کد DOCXREFUND55');
        // روی libmagic همراه XAMPP 8.2 (PHP 8.2.32) این فایل application/octet-stream تشخیص داده می‌شود و قاعده قدیمی mimes:docx ردش می‌کرد؛
        // نسخه‌های دیگر libmagic ممکن است درست تشخیص دهند — آزمون عمداً به نتیجه finfo وابسته نیست و در هر دو حالت باید پذیرفته شود.

        $this->upload('docx', new UploadedFile($path, 'refund.docx', null, null, true))
            ->assertRedirect(route('admin.ai.knowledge.index'));

        $doc = AiKnowledgeDocument::firstOrFail();
        $this->assertSame('ready', $doc->status);
        $this->assertStringContainsString('DOCXREFUND55', $doc->chunks()->first()->content);
        $this->assertStringContainsString('بازگشت وجه', $doc->chunks()->first()->content);
    }

    public function test_txt_upload_is_accepted(): void
    {
        $this->upload('txt', UploadedFile::fake()->createWithContent('hours.txt', "ساعات پاسخگویی شنبه تا چهارشنبه\n"))
            ->assertRedirect(route('admin.ai.knowledge.index'));
        $this->assertSame('ready', AiKnowledgeDocument::firstOrFail()->status);
    }

    public function test_spoofed_and_dangerous_files_are_rejected(): void
    {
        $cases = [
            ['pdf', UploadedFile::fake()->createWithContent('fake.pdf', "<?php system(\$_GET['c']); ?>")],      // پسوند PDF، محتوای PHP
            ['docx', UploadedFile::fake()->createWithContent('fake.docx', 'not a zip')],                          // پسوند DOCX، محتوای متنی
            ['txt', UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1; ?>')],                    // پسوند غیرمجاز
            ['txt', UploadedFile::fake()->createWithContent('bin.txt', "MZ\0\0\0binary")],                       // باینری با پسوند txt
            ['pdf', UploadedFile::fake()->createWithContent('doc.docx', '%PDF-1.4')],                             // ناهمخوانی نوع و پسوند
        ];
        foreach ($cases as [$type, $file]) {
            $this->upload($type, $file)->assertRedirect(route('admin.ai.knowledge.create'))->assertSessionHasErrors('file');
        }
        $this->assertSame(0, AiKnowledgeDocument::count());
    }
}
