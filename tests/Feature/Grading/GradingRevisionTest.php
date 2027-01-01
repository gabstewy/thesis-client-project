<?php

use App\Enums\AttendanceStatus;
use App\Models\AssessmentItem;
use App\Models\AttendanceRecord;
use App\Models\GradingPeriod;
use App\Models\Guardian;
use App\Models\InitialGrade;
use App\Models\InitialRelease;
use App\Models\InterventionType;
use App\Models\Score;
use App\Models\User;
use App\Services\Attendance\AttendanceAlerts;
use App\Services\Grading\ClassFinalGradeService;
use App\Services\Grading\EscalationLadder;
use App\Services\Grading\GradeCalculator;
use App\Services\Grading\InitialReleaseService;
use App\Services\Grading\PeriodGradeService;

require_once __DIR__.'/CalculatorWorld.php';

function examColumn(array $world, ?string $kind, string $raw): void
{
    $item = AssessmentItem::create([
        'class_period_id' => $world['classPeriod']->id,
        'grade_component_id' => $world['components']['EX']->id,
        'title' => $kind ?? 'exam',
        'max_score' => '100.00',
        // Each column of a component needs its own slot.
        'sequence' => AssessmentItem::where('class_period_id', $world['classPeriod']->id)->count() + 1,
        'exam_kind' => $kind,
    ]);

    Score::create([
        'assessment_item_id' => $item->id,
        'enrollment_id' => $world['enrollment']->id,
        'raw_score' => $raw,
        'is_missing' => false,
    ]);
}

it('weighs labelled exam columns 30/30/40', function () {
    $world = calculatorWorld(usesTransmutation: false, weights: ['EX' => '100']);
    examColumn($world, 'summative_1', '100');
    examColumn($world, 'summative_2', '100');
    examColumn($world, 'term_exam', '50');

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->initialGrade)->toBe('80.00')->and($result->isComplete)->toBeTrue();
});

it('stays incomplete until all three tests are recorded', function () {
    $world = calculatorWorld(usesTransmutation: false, weights: ['EX' => '100']);
    examColumn($world, 'summative_1', '90');

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->initialGrade)->toBe('90.00')->and($result->isComplete)->toBeFalse();
});

it('releases initial grades once and steps the intervention up at the term grade', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '50');
    $steps = collect([1, 2, 3])->map(fn (int $step) => InterventionType::create(['name' => "Step {$step}", 'escalation_step' => $step]));
    $release = InitialRelease::create([
        'semester_id' => $world['offering']->semester_id,
        'grading_period_id' => $world['classPeriod']->grading_period_id,
        'release_on' => today(),
    ]);

    expect(app(InitialReleaseService::class)->releaseDue())->toBe(1)
        ->and(app(InitialReleaseService::class)->releaseDue())->toBe(0)
        ->and(InitialGrade::count())->toBe(1)
        ->and($release->fresh()->released_at)->not->toBeNull();

    $grade = app(PeriodGradeService::class)->recompute($world['classPeriod'], $world['enrollment']);

    // The release was the first check below 75, so the term grade is the second.
    expect(app(EscalationLadder::class)->recommend($grade)['name'])->toBe($steps[1]->name);
});

it('treats a one-term elective as final after its one term', function () {
    $world = calculatorWorld();
    GradingPeriod::factory()->create(['grading_scheme_id' => $world['scheme']->id, 'name' => 'Term 2', 'sequence' => 2]);
    $world['offering']->update(['grading_period_id' => $world['classPeriod']->grading_period_id]);
    calculatorUniformScores($world, '80');
    app(PeriodGradeService::class)->post($world['classPeriod'], User::factory()->create());

    $summary = app(ClassFinalGradeService::class)->summarize($world['offering']->fresh());

    expect($summary['terms'])->toHaveCount(1)
        ->and($summary['students'][0]['is_provisional'])->toBeFalse();
});

it('warns after five absences in a row', function () {
    $records = collect(range(1, 5))->map(fn (int $day) => new AttendanceRecord([
        'attended_on' => "2026-08-0{$day}",
        'status' => AttendanceStatus::Absent,
    ]));

    expect(app(AttendanceAlerts::class)->messages($records))->toHaveCount(1)
        ->and(app(AttendanceAlerts::class)->messages($records->take(4)))->toBeEmpty();
});

it('opens the release settings and new class pages with a term in the list', function () {
    calculatorWorld();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.release-settings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('terms', 1));
    $this->actingAs($admin)->get(route('admin.class-offerings.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('terms', 1));
});

it('shows a released initial grade on the parent page', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '80');
    $guardian = Guardian::factory()->create();
    $guardian->students()->attach($world['enrollment']->student_id);
    app(InitialReleaseService::class)->release(InitialRelease::create([
        'semester_id' => $world['offering']->semester_id,
        'grading_period_id' => $world['classPeriod']->grading_period_id,
        'release_on' => today(),
    ]));

    $this->actingAs($guardian->user)->get(route('guardian.home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('students.0.initialGrades', 1));
});
