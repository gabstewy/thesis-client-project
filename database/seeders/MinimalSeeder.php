<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\YearLevel;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WeightProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * A clean starting point for testing by hand: one account per role and
 * one of each school record, plus the grading rules and message
 * templates the system needs to work. DEVELOPMENT ONLY.
 *
 * Use: php artisan migrate:fresh --seeder=MinimalSeeder
 */
class MinimalSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PASSWORD = 'demo-password-1';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(SchemeSeeder::class);
        $this->call(NotificationTemplateSeeder::class);

        $this->account('admin', 'Demo Admin', UserRole::Admin);

        $teacher = Teacher::firstOrCreate(
            ['employee_no' => 'TEACHER1'],
            [
                'user_id' => $this->account('teacher1', 'Demo Teacher', UserRole::Teacher)->id,
                'full_name' => 'Demo Teacher',
                'is_active' => true,
            ]
        );

        $student = Student::firstOrCreate(
            ['student_no' => 'STU-001'],
            [
                'user_id' => $this->account('stu-001', 'Ana Cruz', UserRole::Student)->id,
                'first_name' => 'Ana',
                'last_name' => 'Cruz',
                'contact_no' => '09171234567',
                'is_active' => true,
            ]
        );

        $guardian = Guardian::firstOrCreate(
            ['user_id' => $this->account('parent1', 'Demo Parent', UserRole::Guardian)->id],
            ['full_name' => 'Demo Parent', 'contact_no' => '09171234567', 'is_active' => true]
        );
        $guardian->students()->syncWithoutDetaching([$student->id => ['relationship' => 'Mother']]);

        $year = SchoolYear::firstOrCreate(['name' => '2026-2027'], ['is_current' => true]);

        $semester = Semester::firstOrCreate(
            ['school_year_id' => $year->id, 'name' => 'First Semester'],
            ['start_date' => '2026-08-01', 'end_date' => '2027-03-31', 'is_current' => true]
        );

        $section = Section::firstOrCreate(
            ['code' => 'STEM 11A'],
            ['year_level' => YearLevel::Grade11->value, 'strand' => 'STEM', 'adviser_id' => $teacher->id]
        );

        $subject = Subject::firstOrCreate(
            ['code' => 'MATH11'],
            [
                'title' => 'General Mathematics',
                'is_active' => true,
                'weight_profile_id' => WeightProfile::where('name', 'Core and academic electives')->firstOrFail()->id,
            ]
        );

        ClassOffering::firstOrCreate(
            ['semester_id' => $semester->id, 'section_id' => $section->id, 'subject_id' => $subject->id],
            ['teacher_id' => $teacher->id, 'room' => 'Room 101']
        );

        Enrollment::firstOrCreate(
            ['student_id' => $student->id, 'semester_id' => $semester->id],
            ['section_id' => $section->id, 'status' => EnrollmentStatus::Enrolled]
        );
    }

    private function account(string $username, string $name, UserRole $role): User
    {
        return User::firstOrCreate(
            ['username' => $username],
            ['name' => $name, 'password' => self::PASSWORD, 'role' => $role, 'is_active' => true]
        );
    }
}
