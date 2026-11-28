<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Student;
use App\Services\PdfReportService;
use App\Services\ReportDataBuilder;
use App\Support\ReportLayout;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public parent portal at /hasil: look a student up by NISN or NIPD and show the final CEFR results.
 * Only finalised classes are ever shown. The found student lives in the session for 2 hours,
 * so the URL never carries the student number.
 */
class ParentPortalController extends Controller
{
    private const SESSION_KEY = 'portal';

    private const TTL_MINUTES = 120;

    /** One message for every miss, so the portal never confirms whether a number exists. */
    public const NOT_FOUND = 'Data tidak ditemukan atau hasil belum tersedia. Hubungi wali kelas.';

    public function __construct(private Settings $settings, private ReportDataBuilder $builder) {}

    public function show(Request $request): Response
    {
        if (! $this->enabled()) {
            return Inertia::render('Portal/Search', ['closed' => true]);
        }

        $student = $this->sessionStudent($request);
        $finals = $student ? $this->finalEnrollments($student) : null;

        if (! $student || $finals->isEmpty()) {
            $request->session()->forget(self::SESSION_KEY);

            return Inertia::render('Portal/Search', ['closed' => false]);
        }

        $selected = $finals->firstWhere('id', (int) $request->query('periode')) ?? $finals->first();
        $r = $this->builder->build($selected, $this->paper());
        $s = $r['sections'];

        return Inertia::render('Portal/Result', [
            'student' => [
                'name' => $student->name,
                'nisn' => $student->nisn,
                'nipd' => $student->nipd,
                'class' => $r['student']['class'],
                'grade' => $r['student']['grade'],
                'homeroom' => $r['teachers']['homeroom'] ?: null,
            ],
            'periods' => $finals->map(fn (Enrollment $e) => [
                'enrollment_id' => $e->id,
                'term' => $e->classroom->term->fullLabel(),
                'class' => $e->classroom->name,
            ])->values(),
            'selected' => $selected->id,
            'result' => [
                'term' => $r['term']['year'].' • '.$r['term']['label'],
                'overall' => $r['overall'],
                'skills' => array_map(fn ($k) => [
                    ...array_intersect_key($k, array_flip(['key', 'label', 'score', 'raw', 'max', 'level', 'bg', 'fg'])),
                    'can_do' => $s['can_do'] ? $k['can_do'] : null,
                    'next_step' => $s['can_do'] ? $k['next_step'] : null,
                ], $r['skills']),
                'natgeo' => $r['natgeo_card'],
                'chart' => $r['chart'],
                'comment' => $r['comment'],
            ],
        ]);
    }

    /** The official report PDF of one of the session student's final periods. */
    public function pdf(Request $request, Enrollment $enrollment, PdfReportService $pdf): HttpResponse
    {
        $student = $this->enabled() ? $this->sessionStudent($request) : null;
        abort_unless($student && $this->finalEnrollments($student)->contains('id', $enrollment->id), 404);

        $data = $this->builder->build($enrollment, $this->paper());

        return response($pdf->render($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.ReportDataBuilder::filename($data).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function paper(): string
    {
        return ReportLayout::normalize($this->settings->get('report_layout'))['paper_default'];
    }

    public function search(Request $request): RedirectResponse
    {
        if (! $this->enabled()) {
            return redirect()->route('portal.show');
        }

        $data = $request->validate(
            ['number' => ['required', 'string', 'max:30']],
            ['number.required' => 'Isi NISN atau NIPD.', 'number.max' => self::NOT_FOUND],
        );
        $number = preg_replace('/\s+/', '', $data['number']);

        $student = $number === '' ? null : Student::query()
            ->where(fn ($q) => $q->where('nisn', $number)->orWhere('nipd', $number))
            ->get()
            ->first(fn (Student $s) => $this->finalEnrollments($s)->isNotEmpty());

        if (! $student) {
            return back()->withErrors(['number' => self::NOT_FOUND]);
        }

        $request->session()->put(self::SESSION_KEY, [
            'student_id' => $student->id,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ]);

        return redirect()->route('portal.show');
    }

    public function leave(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('portal.show');
    }

    private function enabled(): bool
    {
        return (bool) $this->settings->get('parent_portal_enabled');
    }

    private function sessionStudent(Request $request): ?Student
    {
        $s = $request->session()->get(self::SESSION_KEY);

        if (! is_array($s) || ($s['expires_at'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return Student::query()->find($s['student_id'] ?? null);
    }

    /** The student's enrollments in finalised classes, newest period first. */
    private function finalEnrollments(Student $student): Collection
    {
        return Enrollment::query()
            ->where('student_id', $student->id)
            ->whereHas('classroom', fn ($q) => $q->where('status', 'final'))
            ->with('classroom.term.academicYear')
            ->get()
            ->sortByDesc(fn (Enrollment $e) => $e->classroom->term->academicYear->name.'#'.$e->classroom->term->semester)
            ->values();
    }
}
