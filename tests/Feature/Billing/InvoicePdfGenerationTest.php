<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceDocument;
use App\Domain\Billing\Services\InvoicePdfService;
use App\Jobs\GenerateInvoicePdfJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Browsershot\Browsershot;
use Tests\TestCase;

class InvoicePdfGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->invoice = Invoice::factory()->create([
            'status' => 'issued',
            'number' => 'INV-2024-001',
            'created_by' => $this->user->id,
        ]);

        // Fake the storage disk
        Storage::fake('private');

        // Mock Browsershot to avoid requiring Chromium binary
        $browsershotMock = $this->mock(Browsershot::class);
        $browsershotMock->shouldReceive('html')->andReturnSelf();
        $browsershotMock->shouldReceive('format')->andReturnSelf();
        $browsershotMock->shouldReceive('paperSize')->andReturnSelf();
        $browsershotMock->shouldReceive('margins')->andReturnSelf();
        $browsershotMock->shouldReceive('timeout')->andReturnSelf();
        $browsershotMock->shouldReceive('showBackground')->andReturnSelf();
        $browsershotMock->shouldReceive('ignoreHttpsErrors')->andReturnSelf();
        $browsershotMock->shouldReceive('noSandbox')->andReturnSelf();
        $browsershotMock->shouldReceive('addChromiumArguments')->andReturnSelf();
        $browsershotMock->shouldReceive('pdf')->andReturn('%PDF-test-content');
    }

    /** @test */
    public function it_cannot_generate_pdf_for_draft_invoice()
    {
        Config::set('invoice_pdf.enabled', true);

        $draftInvoice = Invoice::factory()->create([
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $pdfService = app(InvoicePdfService::class);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('PDF cannot be generated for draft invoices.');

        $pdfService->generate($draftInvoice, $this->user);
    }

    /** @test */
    public function it_checks_pdf_generation_disabled_behavior()
    {
        Config::set('invoice_pdf.enabled', false);

        $pdfService = app(InvoicePdfService::class);

        $this->expectException(\App\Domain\Billing\Services\PdfGenerationDisabledException::class);
        $this->expectExceptionMessage('PDF generation is disabled for this environment.');

        $pdfService->generate($this->invoice, $this->user);
    }

    /** @test */
    public function it_generates_pdf_successfully_for_issued_invoice()
    {
        Config::set('invoice_pdf.enabled', true);
        Config::set('invoice_pdf.mode', 'local');

        $pdfService = app(InvoicePdfService::class);

        $document = $pdfService->generate($this->invoice, $this->user);

        $this->assertInstanceOf(InvoiceDocument::class, $document);
        $this->assertEquals(1, $document->version);
        $this->assertEquals('pdf', $document->type);
        $this->assertEquals($this->invoice->id, $document->invoice_id);
        $this->assertEquals($this->user->id, $document->generated_by);
        $this->assertNotNull($document->sha256);

        // Check file was stored
        Storage::disk($document->disk)->assertExists($document->path);

        // Check activity was logged
        $this->assertDatabaseHas('activities', [
            'subject_type' => Invoice::class,
            'subject_id' => $this->invoice->id,
            'properties->document_id' => $document->id,
            'properties->version' => 1,
        ]);
    }

    /** @test */
    public function it_creates_new_version_when_regenerating_pdf()
    {
        Config::set('invoice_pdf.enabled', true);

        $pdfService = app(InvoicePdfService::class);

        // Generate first version
        $document1 = $pdfService->generate($this->invoice, $this->user);
        $this->assertEquals(1, $document1->version);

        // Generate second version
        $document2 = $pdfService->generate($this->invoice, $this->user);
        $this->assertEquals(2, $document2->version);

        // Verify both documents exist
        $this->assertCount(2, InvoiceDocument::where('invoice_id', $this->invoice->id)->get());
        Storage::disk($document1->disk)->assertExists($document1->path);
        Storage::disk($document2->disk)->assertExists($document2->path);
    }

    /** @test */
    public function it_uses_queue_for_vps_mode()
    {
        Config::set('invoice_pdf.enabled', true);
        Config::set('invoice_pdf.mode', 'vps');

        Queue::fake();

        // Create a mock PDF service that simulates VPS mode behavior
        $pdfService = app(InvoicePdfService::class);

        // For VPS mode, the service should dispatch the job
        \Illuminate\Support\Facades\Bus::fake();

        $document = $pdfService->generate($this->invoice, $this->user);

        // Verify the job was dispatched
        \Illuminate\Support\Facades\Bus::assertDispatched(GenerateInvoicePdfJob::class);

        // Verify a placeholder document was returned
        $this->assertInstanceOf(InvoiceDocument::class, $document);
        $this->assertEquals($this->invoice->id, $document->invoice_id);
    }

    /** @test */
    public function it_queues_pdf_generation_job_properly()
    {
        Bus::fake();

        Config::set('invoice_pdf.enabled', true);
        Config::set('invoice_pdf.mode', 'vps');

        // Create the job directly
        $job = new GenerateInvoicePdfJob($this->invoice, $this->user);

        Bus::assertNotDispatched(GenerateInvoicePdfJob::class);

        // Verify job properties
        $this->assertEquals($this->invoice->id, $job->invoice->id);
        $this->assertEquals($this->user->id, $job->user->id);
    }

    /** @test */
    public function it_generates_correct_file_path()
    {
        $pdfService = app(InvoicePdfService::class);

        $reflection = new \ReflectionClass($pdfService);
        $method = $reflection->getMethod('generateFilePath');
        $method->setAccessible(true);

        $path = $method->invoke($pdfService, $this->invoice, 1);

        $expectedPath = "invoices/{$this->invoice->billing_profile_id}/" .
            ($this->invoice->issue_date?->year ?? now()->year) .
            "/{$this->invoice->number}/v1.pdf";

        $this->assertEquals($expectedPath, $path);
    }

    /** @test */
    public function it_checks_next_pdf_version_calculation()
    {
        $pdfService = app(InvoicePdfService::class);

        $reflection = new \ReflectionClass($pdfService);
        $method = $reflection->getMethod('nextPdfVersion');
        $method->setAccessible(true);

        // First version
        $version1 = $method->invoke($pdfService, $this->invoice);
        $this->assertEquals(1, $version1);

        // Create first document
        InvoiceDocument::factory()->create([
            'invoice_id' => $this->invoice->id,
            'type' => 'pdf',
            'version' => 1,
        ]);

        // Second version
        $version2 = $method->invoke($pdfService, $this->invoice);
        $this->assertEquals(2, $version2);
    }

    /** @test */
    public function it_renders_html_correctly()
    {
        $pdfService = app(InvoicePdfService::class);

        $html = $pdfService->renderHtml($this->invoice);

        $this->assertStringContainsString('<title>Invoice', $html);
        $this->assertStringContainsString($this->invoice->number ?? 'INV-', $html);
        $this->assertStringContainsString('Invoice', $html);
    }

    /** @test */
    public function it_handles_file_integrity_changes()
    {
        Config::set('invoice_pdf.enabled', true);

        $pdfService = app(InvoicePdfService::class);
        $document = $pdfService->generate($this->invoice, $this->user);

        // Verify initial integrity
        $this->assertTrue($document->verifyIntegrity());

        // Modify the file content
        Storage::disk($document->disk)->put($document->path, 'modified-content');

        // Integrity should fail
        $this->assertFalse($document->verifyIntegrity());
    }

    /** @test */
    public function it_cleans_up_failed_generation_attempts()
    {
        Config::set('invoice_pdf.enabled', true);

        // Mock Browsershot to fail
        $this->mock(Browsershot::class, function ($mock) {
            $mock->shouldReceive('html')->andReturnSelf();
            $mock->shouldReceive('format')->andReturnSelf();
            $mock->shouldReceive('paperSize')->andReturnSelf();
            $mock->shouldReceive('margins')->andReturnSelf();
            $mock->shouldReceive('timeout')->andReturnSelf();
            $mock->shouldReceive('showBackground')->andReturnSelf();
            $mock->shouldReceive('ignoreHttpsErrors')->andReturnSelf();
            $mock->shouldReceive('noSandbox')->andReturnSelf();
            $mock->shouldReceive('addChromiumArguments')->andReturnSelf();
            $mock->shouldReceive('pdf')->andThrow(new \Exception('PDF generation failed'));
        });

        $pdfService = app(InvoicePdfService::class);

        try {
            $pdfService->generate($this->invoice, $this->user);
            $this->fail('Expected exception was not thrown');
        } catch (\Exception $e) {
            $this->assertStringContainsString('PDF generation failed', $e->getMessage());
        }

        // No document should have been created
        $this->assertEquals(0, InvoiceDocument::count());

        // No file should exist in storage
        $this->assertEmpty(Storage::disk('private')->allFiles());
    }
}