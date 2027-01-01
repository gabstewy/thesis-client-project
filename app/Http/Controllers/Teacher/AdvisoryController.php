<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\PeriodGrade;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Services\Attendance\AttendanceAlerts;
use App\Services\Grading\EscalationLadder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/** Read-only view of a teacher's own advisory sections. */
class AdvisoryController extends Controller
{
    public function index(Request $request): Response
    {
        $teacher = $request->user()->teacher;
        $sections = $teacher === null ? collect() : $teacher->advisedSections()->orderBy('code')->get();
        $section = $sections->firstWhere('id', (int) $request->query('section')) ?? $sections->first();

        $semesters = $section === null ? collect() : Semester::with('schoolYear')
            ->whereIn('id', $section->enrollments()->select('semester_id'))
            ->orderByDesc('id')->get();
        $semester = $semesters->firstWhere('id', (int) $request->query('semester'))
            ?? $semesters->firstWhere('is_current', true)
            ?? $semesters->first();

        $enrollments = $semester === null ? collect() : $this->enrollments($section, $semester->id);
        $grades = $this->grades($enrollments);
        $attendance = $this->attendance($enrollments);
        $codes = $section === null ? collect() : $section->classOfferings()->with('subject')->get()
            ->mapWithKeys(fn ($offering) => [$offering->id => $offering->subject->code]);

        return Inertia::render('teacher/advisory', [
            'sections' => $sections->map(fn (Section $item) => ['id' => $item->id, 'code' => $item->code])->values(),
            'semesters' => $semesters->map(fn (Semester $item) => ['id' => $item->id, 'label' => $item->schoolYear->name.' · '.$item->name])->values(),
            'sectionId' => $section?->id,
            'semesterId' => $semester?->id,
            'students' => $enrollments->map(function (Enrollment $enrollment) use ($grades, $attendance, $codes, $section, $semester) {
                // The latest computed grade of each subject.
                $latest = ($grades->get($enrollment->id) ?? collect())
                    ->groupBy(fn (PeriodGrade $grade) => $grade->classPeriod->class_offering_id)
                    ->map(fn (Collection $rows) => $rows->sortByDesc(fn (PeriodGrade $grade) => $grade->classPeriod->gradingPeriod->sequence)->first());
                $records = $attendance->get($enrollment->id) ?? collect();

                return [
                    'id' => $enrollment->student_id,
                    'student_no' => $enrollment->student->student_no,
                    'name' => $enrollment->student->last_name.', '.$enrollment->student->first_name,
                    'subjects' => $latest->count(),
                    'at_risk' => $latest->where('status_color', 'Red')->count(),
                    'watch' => $latest->where('status_color', 'Yellow')->count(),
                    'absences' => $records->filter(fn (AttendanceRecord $record) => $record->status->value === 'absent')->count(),
                    'alerts' => $records->groupBy('class_offering_id')
                        ->flatMap(fn (Collection $rows, int $offeringId) => collect(app(AttendanceAlerts::class)->messages($rows))
                            ->map(fn (string $message) => $codes->get($offeringId).': '.$message))
                        ->values(),
                    'url' => route('teacher.advisory.student', [$section, $enrollment->student_id], false).'?semester='.$semester->id,
                ];
            })->values(),
        ]);
    }

    public function student(Request $request, Section $section, Student $student): Response
    {
        $teacher = $request->user()->teacher;
        abort_unless($teacher !== null && (int) $section->adviser_id === (int) $teacher->id, 403);

        $enrollment = $section->enrollments()
            ->where('student_id', $student->id)
            ->when($request->query('semester'), fn ($query, $semester) => $query->where('semester_id', (int) $semester))
            ->latest('semester_id')
            ->firstOrFail();

        $grades = $this->grades(collect([$enrollment]))->get($enrollment->id) ?? collect();
        $records = $this->attendance(collect([$enrollment]))->get($enrollment->id) ?? collect();

        $subjects = $section->classOfferings()
            ->where('semester_id', $enrollment->semester_id)
            ->with(['subject', 'teacher'])
            ->get()
            ->sortBy(fn ($offering) => $offering->subject->code)
            ->map(function ($offering) use ($grades, $records) {
                $own = $records->where('class_offering_id', $offering->id)->countBy(fn (AttendanceRecord $record) => $record->status->value);

                return [
                    'id' => $offering->id,
                    'subject' => $offering->subject->code.' · '.$offering->subject->title,
                    'teacher' => $offering->teacher?->full_name,
                    'alerts' => app(AttendanceAlerts::class)->messages($records->where('class_offering_id', $offering->id)),
                    'attendance' => collect(['present', 'absent', 'late', 'excused'])->mapWithKeys(fn (string $key) => [$key => $own->get($key, 0)]),
                    'terms' => $grades
                        ->filter(fn (PeriodGrade $grade) => $grade->classPeriod->class_offering_id === $offering->id)
                        ->sortBy(fn (PeriodGrade $grade) => $grade->classPeriod->gradingPeriod->sequence)
                        ->map(fn (PeriodGrade $grade) => [
                            'term' => $grade->classPeriod->gradingPeriod->name,
                            'initial' => $grade->initial_grade,
                            'grade' => $grade->total_grade,
                            'status' => $grade->status_label,
                            'descriptor' => $grade->descriptive_equivalent,
                            'next_step' => app(EscalationLadder::class)->recommend($grade),
                            'state' => $grade->classPeriod->status->value,
                            'interventions' => $grade->interventions->map(fn ($item) => $item->interventionType->name)->values(),
                        ])->values(),
                ];
            })->values();

        return Inertia::render('teacher/advisory-student', [
            'student' => ['name' => $student->first_name.' '.$student->last_name, 'student_no' => $student->student_no, 'contact_no' => $student->contact_no],
            'guardians' => $student->guardians()->get()->map(fn ($guardian) => [
                'id' => $guardian->id,
                'name' => $guardian->full_name,
                'relationship' => $guardian->pivot->relationship,
                'contact_no' => $guardian->contact_no,
            ]),
            'section' => $section->code,
            'subjects' => $subjects,
            'backUrl' => route('teacher.advisory.index', ['section' => $section->id, 'semester' => $enrollment->semester_id], false),
        ]);
    }

    private function enrollments(Section $section, int $semesterId): Collection
    {
        return $section->enrollments()
            ->where('semester_id', $semesterId)
            ->where('status', EnrollmentStatus::Enrolled)
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->with('student')
            ->get()
            ->sortBy(fn (Enrollment $enrollment) => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();
    }

    /** Grades of this section's own classes, keyed by enrollment. */
    private function grades(Collection $enrollments): Collection
    {
        $first = $enrollments->first();

        return $first === null ? collect() : PeriodGrade::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereHas('classPeriod.classOffering', fn ($query) => $query
                ->where('section_id', $first->section_id)
                ->where('semester_id', $first->semester_id))
            ->with(['classPeriod.gradingPeriod', 'interventions.interventionType'])
            ->get()
            ->groupBy('enrollment_id');
    }

    private function attendance(Collection $enrollments): Collection
    {
        return AttendanceRecord::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->groupBy('enrollment_id');
    }
}
