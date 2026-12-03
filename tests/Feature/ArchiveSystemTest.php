<?php

namespace Tests\Feature;

use App\Models\ArchiveBox;
use App\Models\BoxMovement;
use App\Models\Department;
use App\Models\PrintBatch;
use App\Models\User;
use App\Services\ExcelArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ArchiveSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_and_dashboard_render(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200)->assertSee('جماعة قصبة تادلة');

        $admin = User::where('email', 'admin@ckt.ma')->firstOrFail();

        $this->post('/login', [
            'email' => 'admin@ckt.ma',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->actingAs($admin)->get('/')
            ->assertStatus(200)
            ->assertSee('البحث السريع في أرشيف المكتب والمصلحة')
            ->assertSee('CKT-RH-2026-0001');
    }

    public function test_role_access_control_and_per_department_isolation(): void
    {
        $agent = User::where('email', 'rh@ckt.ma')->firstOrFail();
        $admin = User::where('email', 'admin@ckt.ma')->firstOrFail();
        $finBox = ArchiveBox::where('archive_code', 'CKT-FIN-2025-0001')->firstOrFail();

        $this->actingAs($agent)->get('/departments')->assertStatus(403);
        $this->actingAs($agent)->get('/users')->assertStatus(403);
        $this->actingAs($agent)->get('/designer')->assertStatus(200);

        // Agent scoped strictly to RH: sees RH boxes, cannot see or open FIN boxes
        $this->actingAs($agent)->get('/archives')
            ->assertStatus(200)
            ->assertSee('CKT-RH-2026-0001')
            ->assertDontSee('CKT-FIN-2025-0001');

        $this->actingAs($agent)->get("/archives/{$finBox->id}")->assertStatus(403);

        // Office guide for agent is scoped to their own department
        $this->actingAs($agent)->get('/guide')
            ->assertStatus(200)
            ->assertSee('دليل تنظيم الأرشيف داخل المكتب')
            ->assertSee('مصلحة الموارد البشرية')
            ->assertSee('toggleTheme');

        // Admin can access all departments & management pages
        $this->actingAs($admin)->get('/departments')->assertStatus(200);
        $this->actingAs($admin)->get('/users')->assertStatus(200);
        $this->actingAs($admin)->get("/archives/{$finBox->id}")->assertStatus(200);
    }

    public function test_designer_commit_saves_boxes_entries_batch_and_generates_pdf(): void
    {
        $admin = User::where('email', 'admin@ckt.ma')->firstOrFail();
        $rh = Department::where('code', 'RH')->firstOrFail();

        // Next number API
        $this->actingAs($admin)
            ->getJson("/designer/next-number?department_id={$rh->id}&year=2026")
            ->assertStatus(200)
            ->assertJsonStructure(['next_box_number', 'box_label', 'archive_code']);

        // Commit mixed-format batch (spine-wide + cover-a5 with retiree names)
        $response = $this->actingAs($admin)->postJson('/designer/commit', [
            'batch_name' => 'دفعة اختبار 2026',
            'margin_mm' => 8,
            'ink_saver' => false,
            'show_cut_guides' => true,
            'items' => [
                [
                    'department_id' => $rh->id,
                    'title_ar' => 'ملفات الترقية الاستثنائية 2026',
                    'title_fr' => 'Avancement Exceptionnel 2026',
                    'year' => 2026,
                    'box_label' => 'علبة رقم: 10',
                    'details' => "1. السيد: كريم بنعلي [PPR-99001] - متصرف من الدرجة الأولى (31/12/2026)\n2. السيدة: سلمى العلمي [PPR-99002] - مهندس دولة (31/12/2026)",
                    'cote_archive' => 'RH-09-EXP/2026',
                    'room' => 'قاعة الأرشيف 1',
                    'cabinet' => 'خزانة D',
                    'shelf' => 'رف 04',
                    'retention_years' => 30,
                    'final_disposition' => 'conservation',
                    'language_mode' => 'bi',
                    'format' => 'cover-a5',
                    'color' => 'emerald',
                    'show_logo' => true,
                    'show_department' => true,
                    'show_qr' => true,
                    'style_theme' => 'classic',
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['batch_id', 'pdf_url', 'items']);

        $boxId = $response->json('items.0.box_id');
        $box = ArchiveBox::with('entries')->findOrFail($boxId);

        // Auto-parsed employee entries should be searchable!
        $this->assertCount(2, $box->entries);
        $this->assertEquals('كريم بنعلي', $box->entries[0]->full_name);
        $this->assertEquals('PPR-99001', $box->entries[0]->reference_no);

        // Global search finds box by employee name!
        $this->actingAs($admin)
            ->get('/archives?q=' . urlencode('كريم بنعلي'))
            ->assertStatus(200)
            ->assertSee($box->archive_code);

        // Public QR scan page works without auth!
        auth()->logout();
        $this->get('/scan/' . $box->qr_token)
            ->assertStatus(200)
            ->assertSee($box->archive_code)
            ->assertSee('كريم بنعلي')
            ->assertSee('خزانة D');

        // Vector mPDF PDF export returns valid PDF binary!
        $pdfRes = $this->actingAs($admin)->get("/archives/{$box->id}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Batch PDF export returns valid PDF binary!
        $batch = PrintBatch::findOrFail($response->json('batch_id'));
        $batchPdfRes = $this->actingAs($admin)->get("/print-batches/{$batch->id}/pdf");
        $batchPdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $batchPdfRes->getContent());
    }

    public function test_box_checkout_and_return_workflow(): void
    {
        $admin = User::where('email', 'admin@ckt.ma')->firstOrFail();
        $box = ArchiveBox::where('status', 'archived')->firstOrFail();

        $this->actingAs($admin)->post("/archives/{$box->id}/checkout", [
            'borrower_name' => 'الأستاذ طارق بنجلون',
            'borrower_service' => 'مكتب الشؤون القانونية',
            'purpose' => 'مراجعة ملف إداري',
            'due_at' => now()->addDays(5)->toDateString(),
        ])->assertRedirect();

        $box->refresh();
        $this->assertEquals('lent', $box->status);

        $movement = BoxMovement::where('archive_box_id', $box->id)->whereNull('returned_at')->firstOrFail();

        $this->actingAs($admin)->post("/movements/{$movement->id}/return", [
            'return_notes' => 'تم الإرجاع بحالة جيدة',
        ])->assertRedirect();

        $box->refresh();
        $movement->refresh();
        $this->assertEquals('archived', $box->status);
        $this->assertNotNull($movement->returned_at);
    }

    public function test_excel_template_import_and_registry_export(): void
    {
        $admin = User::where('email', 'admin@ckt.ma')->firstOrFail();
        $rh = Department::where('code', 'RH')->firstOrFail();

        // Download Excel template
        $this->actingAs($admin)->get('/designer/excel-template/boxes')->assertStatus(200);
        $this->actingAs($admin)->get('/archives/export-excel')->assertStatus(200);

        // Generate real .xlsx using service and test upload import!
        $excelService = app(ExcelArchiveService::class);
        $tmpPath = $excelService->toTempFile($excelService->buildTemplateSpreadsheet('boxes'));
        $upload = new UploadedFile($tmpPath, 'boxes.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($admin)->post('/designer/import-excel', [
            'file' => $upload,
            'mode' => 'boxes',
            'department_id' => $rh->id,
        ])->assertStatus(200)
            ->assertJsonPath('mode', 'boxes')
            ->assertJsonPath('count', 3);

        @unlink($tmpPath);
    }
}
