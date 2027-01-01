<?php

namespace App\Services\Grading;

use App\Enums\EnrollmentStatus;
use App\Models\ClassPeriod;
use App\Models\InitialGrade;
use App\Models\InitialRelease;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InitialReleaseService
{
    public function __construct(private GradeCalculator $calculator) {}

    /** Release every schedule whose date has arrived. Returns how many ran. */
    public function releaseDue(): int
    {
        $due = InitialRelease::query()
            ->whereNull('released_at')
            ->whereDate('release_on', '<=', today()->toDateString())
            ->get();
        $due->each(fn (InitialRelease $release) => $this->release($release));

        return $due->count();
    }

    /** Take a snapshot of every class's grade so far. Runs once per schedule. */
    public function release(InitialRelease $release): int
    {
        return DB::transaction(function () use ($release): int {
            $release = InitialRelease::query()->lockForUpdate()->findOrFail($release->id);

            if ($release->released_at !== null) {
                return 0;
            }

            $periods = ClassPeriod::query()
                ->where('grading_period_id', $release->grading_period_id)
                ->whereHas('classOffering', fn ($query) => $query->where('semester_id', $release->semester_id))
                ->with('classOffering', 'gradingPeriod')
                ->get()
                ->filter(fn (ClassPeriod $period) => $period->classOffering->runsIn($period->gradingPeriod));
            $count = 0;

            foreach ($periods as $period) {
                $enrollments = $period->classOffering->enrollments()
                    ->where('status', EnrollmentStatus::Enrolled)
                    ->whereHas('student', fn ($query) => $query->where('is_active', true))
                    ->get();

                foreach ($enrollments as $enrollment) {
                    try {
                        $result = $this->calculator->calculate($period, $enrollment);
                    } catch (RuntimeException) {
                        continue 2; // class without a usable weight profile
                    }

                    if ($result->totalGrade === null) {
                        continue; // no scores yet
                    }

                    InitialGrade::updateOrCreate(
                        ['class_period_id' => $period->id, 'enrollment_id' => $enrollment->id],
                        [
                            'initial_release_id' => $release->id,
                            'grade' => $result->totalGrade,
                            'status_color' => $result->statusColor,
                            'status_label' => $result->statusLabel,
                            'descriptor' => $result->descriptiveEquivalent,
                        ],
                    );
                    $count++;
                }
            }

            $release->update(['released_at' => now()]);

            return $count;
        });
    }
}
