<?php

use App\Enums\UserRole;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectSet;
use App\Models\Teacher;
use App\Models\User;

it('lets only the adviser open an advisory student', function () {
    $enrollment = Enrollment::factory()->create();
    $section = $enrollment->section;
    $url = route('teacher.advisory.student', [$section, $enrollment->student]);

    $this->actingAs($section->adviser->user)->get($url)->assertOk();
    $this->actingAs(Teacher::factory()->create()->user)->get($url)->assertForbidden();
});

it('shows a teacher their advisory page and audit log', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($teacher->user)->get(route('teacher.advisory.index'))->assertOk();
    $this->actingAs($teacher->user)->get(route('teacher.audit-log'))->assertOk();
});

it('applies a subject set once, without duplicate classes', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $subjects = Subject::factory()->count(2)->create();
    $section = Section::factory()->create();
    $semester = Semester::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.subject-sets.store'), ['name' => 'STEM 11', 'subject_ids' => $subjects->pluck('id')->all()])
        ->assertSessionHasNoErrors();

    $payload = ['section_id' => $section->id, 'semester_id' => $semester->id];

    foreach (range(1, 2) as $attempt) {
        $this->actingAs($admin)->post(route('admin.subject-sets.apply', SubjectSet::firstOrFail()), $payload)->assertSessionHasNoErrors();
    }

    expect(ClassOffering::count())->toBe(2);
});
