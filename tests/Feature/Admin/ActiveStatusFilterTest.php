<?php

use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\MessageTemplate;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\NotificationTemplateSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('filters active and inactive records on lists that expose those statuses', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $inactiveStudent = Student::factory()->inactive()->create();
    Student::factory()->create();
    $inactiveTeacher = Teacher::factory()->inactive()->create();
    Teacher::factory()->create();
    $inactiveGuardian = Guardian::factory()->inactive()->create();
    Guardian::factory()->create();
    $inactiveSubject = Subject::factory()->inactive()->create();
    Subject::factory()->create();

    $this->seed(NotificationTemplateSeeder::class);
    $inactiveTemplate = MessageTemplate::query()->firstOrFail();
    $inactiveTemplate->update(['is_active' => false]);

    $this->actingAs($admin);

    $lists = [
        ['admin.students.index', 'students', $inactiveStudent->id],
        ['admin.teachers.index', 'teachers', $inactiveTeacher->id],
        ['admin.guardians.index', 'guardians', $inactiveGuardian->id],
        ['admin.subjects.index', 'subjects', $inactiveSubject->id],
    ];

    foreach ($lists as [$route, $prop, $expectedId]) {
        $this->get(route($route, ['status' => 'inactive']))
            ->assertInertia(fn (Assert $page) => $page
                ->has("$prop.data", 1)
                ->where("$prop.data.0.id", $expectedId)
                ->where('filters.status', 'inactive'));

        $this->get(route($route, ['status' => 'active']))
            ->assertInertia(fn (Assert $page) => $page
                ->has("$prop.data", 1)
                ->where("$prop.data.0.is_active", true)
                ->where('filters.status', 'active'));
    }

    $this->get(route('admin.message-templates.index', ['status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates', 1)
            ->where('templates.0.id', $inactiveTemplate->id)
            ->where('filters.status', 'inactive'));

    $this->get(route('admin.message-templates.index', ['status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('templates', 3)
            ->where('filters.status', 'active'));
});

it('validates the status filter and retains it in paginated list links', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    Student::factory()->count(16)->inactive()->create();

    $this->actingAs($admin)
        ->get(route('admin.students.index', ['status' => 'unknown']))
        ->assertSessionHasErrors('status');

    $response = $this->actingAs($admin)
        ->get(route('admin.students.index', ['status' => 'inactive', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.total', 16)
            ->where('filters.status', 'inactive'));

    $links = $response->viewData('page')['props']['students']['links'];
    $urls = implode(' ', array_column($links, 'url'));

    expect($urls)->toContain('status=inactive');
});
