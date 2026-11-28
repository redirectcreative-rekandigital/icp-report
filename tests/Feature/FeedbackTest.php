<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Score;
use App\Models\Student;
use App\Services\TermService;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->completeSetup();
    $this->withPinSession();
    [$this->term] = app(TermService::class)->createTerm(AcademicYear::create(['name' => '2026/2027']), 1, null);
    $this->c4a = Classroom::create(['term_id' => $this->term->id, 'grade' => 4, 'name' => '4A']);
    $this->c5a = Classroom::create(['term_id' => $this->term->id, 'grade' => 5, 'name' => '5A']);
    $this->inertia = fn () => [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(Request::create('/')),
    ];
});

it('shares all four flash kinds with the page', function () {
    $this->withSession(['warning' => 'Sebagian dilewati.', 'info' => 'Tidak ada perubahan.'])
        ->get('/siswa')
        ->assertInertia(fn (Assert $p) => $p
            ->where('flash.warning', 'Sebagian dilewati.')
            ->where('flash.info', 'Tidak ada perubahan.')
            ->where('flash.success', null)
            ->where('flash.error', null));
});

it('reports a partly done bulk action as one warning', function () {
    $this->post('/siswa', ['nipd' => '4001', 'nisn' => '000004001', 'name' => 'Budi', 'classroom_id' => $this->c4a->id]);
    $this->post('/siswa', ['nipd' => '4002', 'nisn' => '000004002', 'name' => 'Ani', 'classroom_id' => $this->c4a->id]);
    $budi = Student::where('nipd', '4001')->first();
    $ani = Student::where('nipd', '4002')->first();
    Score::create(['enrollment_id' => $budi->enrollments()->first()->id, 'listening' => 12]); // Budi cannot change grade

    $this->post('/siswa/massal', ['action' => 'move', 'ids' => [$budi->id, $ani->id], 'classroom_id' => $this->c5a->id])
        ->assertSessionHas('warning', fn ($m) => str_starts_with($m, '1 siswa dipindahkan. 1 siswa gagal:'))
        ->assertSessionMissing('success')
        ->assertSessionMissing('error');
});

it('keeps the user on the page with an error toast when an in-app visit hits a missing record', function () {
    $this->from('/siswa')
        ->get('/kelas/999999', ($this->inertia)())
        ->assertRedirect('/siswa')
        ->assertSessionHas('error', 'Halaman atau data tidak ditemukan.');
});

it('still shows the full error page when the URL is opened directly', function () {
    config(['app.debug' => false]);

    $this->get('/kelas/999999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $p) => $p->component('Error')->where('status', 404));
});
