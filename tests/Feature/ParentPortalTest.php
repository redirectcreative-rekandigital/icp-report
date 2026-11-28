<?php

use App\Http\Controllers\ParentPortalController;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Score;
use App\Models\Student;
use App\Services\FinalizationService;
use App\Services\TermService;
use App\Support\Settings;
use Database\Seeders\CefrReferenceSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->completeSetup();
    $this->seed(CefrReferenceSeeder::class);
    $this->settings()->set(['parent_portal_enabled' => true]);

    [$this->term] = app(TermService::class)->createTerm(AcademicYear::create(['name' => '2026/2027']), 1, '2026-12-18');
    $this->class = Classroom::create(['term_id' => $this->term->id, 'grade' => 4, 'name' => '4A', 'homeroom_teacher' => 'Ibu Rina']);
    $this->student = Student::create(['nipd' => '4001', 'nisn' => '0141234567', 'name' => 'Kevin Wijaya']);
    $e = Enrollment::create(['classroom_id' => $this->class->id, 'student_id' => $this->student->id, 'term_id' => $this->term->id, 'roll_no' => 1]);
    Score::create(['enrollment_id' => $e->id, 'listening' => 19, 'reading' => 15, 'writing' => 12.5, 'speaking' => 16]);
    $this->finalize = fn () => app(FinalizationService::class)->finalize($this->class->fresh());
});

it('shows the closed page and ignores searches while the portal is off', function () {
    $this->settings()->set(['parent_portal_enabled' => false]);
    ($this->finalize)();

    $this->get('/hasil')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Portal/Search')->where('closed', true));
    $this->post('/hasil', ['number' => '4001'])->assertRedirect('/hasil')->assertSessionMissing('portal');
});

it('is closed by default', function () {
    expect(Settings::DEFAULTS['parent_portal_enabled'])->toBeFalse();
});

it('finds a final student by NISN or NIPD without a PIN and keeps the number out of the URL', function (string $number) {
    ($this->finalize)();

    $this->post('/hasil', ['number' => " {$number} "])->assertRedirect('/hasil')->assertSessionHasNoErrors();
    $this->get('/hasil')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->component('Portal/Result')
        ->where('student.name', 'Kevin Wijaya')
        ->has('periods', 1)
        ->where('periods.0.class', '4A'));
})->with(['0141234567', '4001']);

it('answers a draft class and an unknown number with the same message', function () {
    $this->from('/hasil')->post('/hasil', ['number' => '4001'])->assertSessionHasErrors(['number' => ParentPortalController::NOT_FOUND]);
    $this->from('/hasil')->post('/hasil', ['number' => '9999'])->assertSessionHasErrors(['number' => ParentPortalController::NOT_FOUND]);
    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p->component('Portal/Search'));
});

it('still finds an inactive student', function () {
    ($this->finalize)();
    $this->student->update(['is_active' => false]);

    $this->post('/hasil', ['number' => '4001'])->assertSessionHasNoErrors();
    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p->component('Portal/Result'));
});

it('hides results again once the class is un-finalised', function () {
    ($this->finalize)();
    $this->post('/hasil', ['number' => '4001']);
    app(FinalizationService::class)->unfinalize($this->class->fresh(), 'Koreksi nilai');

    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p->component('Portal/Search'));
});

it('forgets the student on "Cari siswa lain" and after 2 hours', function () {
    ($this->finalize)();

    $this->post('/hasil', ['number' => '4001']);
    $this->post('/hasil/keluar')->assertRedirect('/hasil');
    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p->component('Portal/Search'));

    $this->post('/hasil', ['number' => '4001']);
    $this->travel(119)->minutes();
    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p->component('Portal/Result'));
    $this->travel(2)->minutes();
    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p->component('Portal/Search'));
});

it('limits searches to 10 per minute', function () {
    foreach (range(1, 10) as $i) {
        $this->post('/hasil', ['number' => "99{$i}"])->assertRedirect();
    }

    $this->post('/hasil', ['number' => '4001'])->assertStatus(429);
});

it('opens and closes the portal from Pengaturan behind the PIN session', function () {
    $this->settings()->set(['parent_portal_enabled' => false]);
    $this->put('/pengaturan/portal', ['enabled' => true])->assertRedirect('/pin');

    $this->withPinSession();
    $this->get('/pengaturan/portal')->assertInertia(fn (Assert $p) => $p
        ->component('Settings/Portal')->where('enabled', false)->where('url', url('/hasil')));
    $this->put('/pengaturan/portal', ['enabled' => true])->assertSessionHas('success');

    expect(app(Settings::class)->get('parent_portal_enabled'))->toBeTrue();
});

it('shows the final result detail and lets the parent switch periods', function () {
    ($this->finalize)();
    [$next] = app(TermService::class)->createTerm(AcademicYear::first(), 2, '2027-06-18');
    $c2 = Classroom::create(['term_id' => $next->id, 'grade' => 4, 'name' => '4A', 'homeroom_teacher' => 'Ibu Rina']);
    $e2 = Enrollment::create(['classroom_id' => $c2->id, 'student_id' => $this->student->id, 'term_id' => $next->id, 'roll_no' => 1]);
    Score::create(['enrollment_id' => $e2->id, 'listening' => 22, 'reading' => 20, 'writing' => 18, 'speaking' => 21]);
    app(FinalizationService::class)->finalize($c2);
    $old = Enrollment::where('classroom_id', $this->class->id)->value('id');

    $this->post('/hasil', ['number' => '4001']);
    $this->get('/hasil')->assertInertia(fn (Assert $p) => $p
        ->where('selected', $e2->id) // newest period first
        ->has('periods', 2)
        ->where('student.nisn', '0141234567')
        ->has('result.skills', 4)
        ->where('result.skills.0.score', '22')
        ->has('result.overall.level')
        ->where('result.chart', fn ($v) => str_starts_with((string) $v, 'data:image/png')));

    $this->get("/hasil?periode={$old}")->assertInertia(fn (Assert $p) => $p
        ->where('selected', $old)->where('result.skills.0.score', '19'));
});

it('downloads the report PDF only for the session student', function () {
    ($this->finalize)();
    $e = Enrollment::where('classroom_id', $this->class->id)->first();

    $this->get("/hasil/rapor/{$e->id}")->assertNotFound();

    $this->post('/hasil', ['number' => '4001']);
    $res = $this->get("/hasil/rapor/{$e->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($res->headers->get('Content-Disposition'))->toContain('Report_4001_');

    $other = Enrollment::create(['classroom_id' => $this->class->id, 'student_id' => Student::create(['nipd' => '4002', 'nisn' => '0149999999', 'name' => 'Lain'])->id, 'term_id' => $this->term->id, 'roll_no' => 2]);
    $this->get("/hasil/rapor/{$other->id}")->assertNotFound();
});
