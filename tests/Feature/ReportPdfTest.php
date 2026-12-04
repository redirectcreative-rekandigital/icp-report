<?php

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Score;
use App\Models\Student;
use App\Services\PdfReportService;
use App\Services\ReportDataBuilder;
use App\Services\TermService;
use App\Support\ReportLayout;
use Database\Seeders\CefrReferenceSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->completeSetup();
    $this->seed(CefrReferenceSeeder::class);
    $this->settings()->set([
        'school_address' => 'Jl. Raya Wonorejo No. 1, Kecamatan Wonorejo, Kabupaten Contoh, Jawa Timur 61234',
        'partner_name' => 'Partner English Academy',
        'city' => 'Sidoarjo',
        'principal_name' => 'Nama Kepala Sekolah, S.Pd., M.Pd.',
        'principal_id_number' => '1234567',
    ]);
    [$this->term] = app(TermService::class)->createTerm(AcademicYear::create(['name' => '2026/2027']), 1, '2026-12-18');
    $this->class = Classroom::create(['term_id' => $this->term->id, 'grade' => 6, 'name' => '6A', 'homeroom_teacher' => 'Ibu Rina Wulandari, S.Pd.']);
    $this->e = Enrollment::create([
        'classroom_id' => $this->class->id,
        'student_id' => Student::create(['nipd' => '6001', 'nisn' => '000006001', 'name' => 'Muhammad Rizki Ramadhan Putra Pratama Wijaya'])->id, // > 32 chars
        'term_id' => $this->term->id,
        'roll_no' => 1,
    ]);
    Score::create(['enrollment_id' => $this->e->id, 'listening' => 19, 'reading' => 15, 'writing' => 12.5, 'speaking' => 16, 'teacher_comment' => str_repeat('Excellent effort and steady growth this semester. ', 12)]);
});

it('renders exactly one page for every preset, paper and the longest comment', function (string $preset, string $paper) {
    $layout = ReportLayout::defaults();
    $layout['preset'] = $preset;
    $layout['sections'] = ReportLayout::PRESETS[$preset];
    $this->settings()->set(['report_layout' => $layout]);

    $data = app(ReportDataBuilder::class)->build($this->e, $paper);
    $pdf = app(PdfReportService::class)->render($data);

    expect(PdfReportService::pageCount($pdf))->toBe(1);
})->with(['lengkap', 'ringkas', 'minimal'])->with(['f4', 'a4']);

it('stays on one page with every section off and with every section on at 20 mm margins', function (bool $on) {
    $layout = ReportLayout::defaults();
    $layout['sections'] = array_fill_keys(ReportLayout::SECTIONS, $on);
    $layout['margin_mm'] = $on ? 20 : 8;
    $this->settings()->set(['report_layout' => $layout]);

    foreach (['f4', 'a4'] as $paper) {
        $pdf = app(PdfReportService::class)->render(app(ReportDataBuilder::class)->build($this->e, $paper));
        expect(PdfReportService::pageCount($pdf))->toBe(1);
    }
})->with([true, false]);

it('creates the font cache folder when a deploy did not ship storage/', function () {
    $dir = storage_path('framework/testing/fonts-'.uniqid());
    config(['dompdf.options.font_dir' => $dir, 'dompdf.options.font_cache' => $dir]);

    try {
        $pdf = app(PdfReportService::class)->render(app(ReportDataBuilder::class)->build($this->e, 'a4'));
        expect(PdfReportService::pageCount($pdf))->toBe(1)->and($dir)->toBeDirectory();
    } finally {
        File::deleteDirectory($dir);
    }
});

it('shows a grey "Belum diisi" card while the grade 6 National Geographic level is empty', function () {
    $html = app(PdfReportService::class)->html(app(ReportDataBuilder::class)->build($this->e, 'a4', forPreview: true));

    expect($html)->toContain('<div class="cap">CEFR LEVEL</div>')
        ->toContain('Belum diisi')
        ->not->toContain('CURRENT LEVEL');
});

it('draws the second placement test all grey with no level marked, and a white kop on request', function () {
    $this->e->score->update(['natgeo_level' => 'A2.2']);
    $layout = ReportLayout::defaults();
    $layout['header']['style'] = 'white';
    $this->settings()->set(['report_layout' => $layout]);

    $html = app(PdfReportService::class)->html(app(ReportDataBuilder::class)->build($this->e->fresh(), 'f4', forPreview: true));

    expect($html)->toContain('FIRST ONLINE PLACEMENT TEST ALIGNED WITH THE CEFR LEVEL MAP')
        ->toContain('SECOND ONLINE PLACEMENT TEST ALIGNED WITH THE CEFR LEVEL MAP')
        ->toContain('<table class="map grey">')
        ->toContain('.kop { background: #fff;')
        ->toContain('.kop .collab b { color: #0B2E6B; }') // dark-blue NatGeo on the white kop
        ->toContain('Academic Year 2026/2027</div>') // no semester in the kop
        ->toContain('<td class="lbl">Class</td><td class="val">6A</td>')
        ->toContain('<td class="val">Semester 1</td>')
        ->toContain('>A2.2</div>')
        ->not->toContain('Grade 6')
        ->and(substr_count($html, 'CURRENT LEVEL:'))->toBe(1) // only the first test is marked
        ->and(substr_count($html, 'class="box cur"'))->toBe(1);

    expect(ReportLayout::normalize(['header' => ['style' => 'bogus']])['header']['style'])->toBe('color')
        ->and(ReportLayout::normalize(null)['paper_default'])->toBe('f4');
});

it('puts the place and date over the principal column', function () {
    $html = app(PdfReportService::class)->html(app(ReportDataBuilder::class)->build($this->e, 'f4', forPreview: true));

    // parent – homeroom – principal: the first two columns get a blank line, the principal's gets the place & date.
    expect(substr_count($html, '<div class="place">&nbsp;</div>'))->toBe(2)
        ->and($html)->toMatch('/<div class="place">Sidoarjo, 18 December 2026<\/div>\s*<div class="role">Principal<\/div>/');
});
