<?php

namespace App\Services\Grading;

use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradingScheme;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class GradeCalculator
{
    /** Share of the exam component: two summative tests and the term exam. */
    public const EXAM_WEIGHTS = ['summative_1' => '30', 'summative_2' => '30', 'term_exam' => '40'];

    public function calculate(ClassPeriod $classPeriod, Enrollment $enrollment): GradeResult
    {
        $offering = $classPeriod->classOffering()->firstOrFail();

        if ((int) $enrollment->section_id !== (int) $offering->section_id
            || (int) $enrollment->semester_id !== (int) $offering->semester_id) {
            throw new InvalidArgumentException('This student is not enrolled in this class.');
        }

        $scheme = $offering->effectiveScheme();
        $profile = $offering->effectiveWeightProfile();

        $items = $classPeriod->assessmentItems()
            ->with(['scores' => fn ($query) => $query->where('enrollment_id', $enrollment->id)])
            ->get();

        // Only the components the profile lists take part (decision 12:
        // a profile may omit a component, and later worksheets must
        // not require one it does not list).
        $rows = $profile->components
            ->sortBy('sequence')
            ->map(fn ($component) => $this->componentRow(
                $component,
                $items->where('grade_component_id', $component->id)
            ))
            ->values();

        $isComplete = $rows->isNotEmpty()
            && $rows->every(fn ($row) => $row['percent'] !== null && $row['pending'] === 0);

        $weighted = $this->weightedTotal($rows);

        if ($weighted === null) {
            return new GradeResult(
                initialGrade: null,
                totalGrade: null,
                isComplete: false,
                breakdown: $rows->all(),
                statusColor: null,
                statusLabel: null,
                numericEquivalent: null,
                descriptiveEquivalent: null,
                isPassing: null,
                suggestedInterventions: collect(),
            );
        }

        // ASSUMPTION: the initial grade is rounded to 2 decimals before
        // the transmutation lookup (decision 12). The scheme's
        // decimal_places setting no longer drives rounding.
        $initialGrade = $this->round($weighted, 2);
        $termGrade = $this->termGrade($scheme, $initialGrade);

        // Pass/fail and status color are decided on the TRANSMUTED term
        // grade (decision 12), via the scheme's passing grade and the
        // effective status rules (class overrides included whole-set).
        $statusRule = $this->pickRow($offering->effectiveStatusRules(), $termGrade);
        $descriptorRow = $this->pickRow($scheme->descriptorRows, $termGrade);
        $isPassing = bccomp($termGrade, (string) $scheme->passing_grade, 2) >= 0;

        $suggested = $statusRule
            ? ($scheme->statusRules()->where('color', $statusRule->color)->first()?->interventionTypes ?? collect())
            : collect();

        return new GradeResult(
            initialGrade: $initialGrade,
            totalGrade: $termGrade,
            isComplete: $isComplete,
            breakdown: $rows->all(),
            statusColor: $statusRule?->color,
            statusLabel: $statusRule?->label,
            // Kept in sync with the term grade: total_grade now holds
            // the transmuted grade itself (decision 12).
            numericEquivalent: $termGrade,
            descriptiveEquivalent: $descriptorRow?->descriptive_equivalent,
            isPassing: $isPassing,
            suggestedInterventions: $suggested,
        );
    }

    /**
     * The term grade for a rounded initial grade: transmuted through
     * the scheme's adjusted table when the scheme uses transmutation
     * (decision 12), otherwise the initial grade rounded to the
     * nearest whole number.
     *
     * ASSUMPTION: when transmutation is on but the scheme has no
     * usable transmutation rows, fall back to the zero-based rounding
     * rather than failing the whole computation. ASSUMPTION (open
     * question): the zero-based term grade rounds to the nearest
     * whole number, half up.
     */
    private function termGrade(GradingScheme $scheme, string $initialGrade): string
    {
        if ($scheme->uses_transmutation) {
            $row = $this->pickRow($scheme->transmutationRows, $initialGrade);

            if ($row !== null && $row->numeric_equivalent !== null) {
                return $this->round((string) $row->numeric_equivalent, 0);
            }
        }

        return $this->round($initialGrade, 0);
    }

    private function componentRow($component, Collection $items): array
    {
        // Labelled exam columns are weighted 30/30/40. With no labels the
        // columns are pooled by points, like any other component.
        $tally = $items->contains(fn ($item) => $item->exam_kind !== null)
            ? $this->examTally($items)
            : $this->tally($items);

        return [
            'code' => $component->code,
            'name' => $component->name,
            'weight' => $component->pivot->weight,
            ...$tally,
        ];
    }

    /** @return array{percent: ?string, counted: int, pending: int} */
    private function examTally(Collection $items): array
    {
        $points = '0';
        $weights = '0';
        $counted = 0;
        // A column without a label would be left out, so it counts as unfinished.
        $pending = $items->whereNull('exam_kind')->count();

        foreach (self::EXAM_WEIGHTS as $kind => $weight) {
            $tally = $this->tally($items->where('exam_kind', $kind));
            $counted += $tally['counted'];
            $pending += $tally['pending'];

            if ($tally['percent'] === null) {
                // Nothing for this test yet.
                $pending += $tally['pending'] === 0 ? 1 : 0;

                continue;
            }

            $points = bcadd($points, bcmul($tally['percent'], $weight, 6), 6);
            $weights = bcadd($weights, $weight, 6);
        }

        return [
            'percent' => bccomp($weights, '0', 6) > 0 ? bcdiv($points, $weights, 4) : null,
            'counted' => $counted,
            'pending' => $pending,
        ];
    }

    /** @return array{percent: ?string, counted: int, pending: int} */
    private function tally(Collection $items): array
    {
        $earned = '0';
        $possible = '0';
        $counted = 0;
        $pending = 0;

        foreach ($items as $item) {
            $score = $item->scores->first();

            if ($item->max_score === null) {
                $pending++;
            } elseif ($score?->is_missing) {
                $possible = bcadd($possible, $item->max_score, 6);
                $counted++;
            } elseif ($score?->raw_score === null) {
                $pending++;
            } else {
                $earned = bcadd($earned, $score->raw_score, 6);
                $possible = bcadd($possible, $item->max_score, 6);
                $counted++;
            }
        }

        $percent = bccomp($possible, '0', 6) > 0
            ? bcmul(bcdiv($earned, $possible, 8), '100', 4)
            : null;

        return [
            'percent' => $percent,
            'counted' => $counted,
            'pending' => $pending,
        ];
    }

    private function weightedTotal(Collection $rows): ?string
    {
        $points = '0';
        $weights = '0';

        foreach ($rows->whereNotNull('percent') as $row) {
            $points = bcadd($points, bcmul($row['percent'], $row['weight'], 6), 6);
            $weights = bcadd($weights, $row['weight'], 6);
        }

        return bccomp($weights, '0', 6) > 0 ? bcdiv($points, $weights, 6) : null;
    }

    private function round(string $value, int $places): string
    {
        $half = '0.'.str_repeat('0', $places).'5';

        return bcadd(bcadd($value, $half, 6), '0', $places);
    }

    private function pickRow(Collection $rows, string $grade)
    {
        return $rows
            ->filter(fn ($row) => bccomp($row->min_score, $grade, 2) <= 0)
            ->sortByDesc('min_score')
            ->first();
    }
}
