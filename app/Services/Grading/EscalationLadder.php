<?php

namespace App\Services\Grading;

use App\Models\InitialGrade;
use App\Models\InterventionType;
use App\Models\PeriodGrade;

/**
 * Stepped interventions. A "check" is an initial grade release or a posted
 * term grade. Each Red check in the same subject and school year moves one
 * step up. A pass in between hides the ladder but does not reset the count.
 */
class EscalationLadder
{
    /** @return ?array{step: int, type_id: int, name: string} */
    public function recommend(PeriodGrade $grade): ?array
    {
        if ($grade->status_color !== 'Red') {
            return null;
        }

        $period = $grade->classPeriod;
        $offering = $period->classOffering;
        $term = $period->gradingPeriod;
        $schoolYearId = $offering->semester->school_year_id;
        $studentId = $grade->enrollment->student_id;
        // Checks are ordered by semester, then by term.
        $now = [$offering->semester_id, $term->sequence];

        $sameSubject = fn ($query) => $query
            ->whereHas('enrollment', fn ($enrollment) => $enrollment->where('student_id', $studentId))
            ->whereHas('classPeriod.classOffering', fn ($class) => $class
                ->where('subject_id', $offering->subject_id)
                ->whereHas('semester', fn ($semester) => $semester->where('school_year_id', $schoolYearId)))
            ->where('status_color', 'Red')
            ->with('classPeriod.classOffering', 'classPeriod.gradingPeriod');

        $order = fn ($row) => [$row->classPeriod->classOffering->semester_id, $row->classPeriod->gradingPeriod->sequence];

        // Releases up to this term (this term's release came before its term grade).
        $earlier = InitialGrade::query()->tap($sameSubject)->get()
            ->filter(fn (InitialGrade $row) => $order($row) <= $now)
            ->count();
        $earlier += PeriodGrade::query()->tap($sameSubject)->where('is_posted', true)->get()
            ->filter(fn (PeriodGrade $row) => $order($row) < $now)
            ->count();

        $step = min(3, $earlier + 1);
        $type = InterventionType::query()->where('escalation_step', $step)->where('is_active', true)->first();

        return $type === null ? null : ['step' => $step, 'type_id' => $type->id, 'name' => $type->name];
    }
}
