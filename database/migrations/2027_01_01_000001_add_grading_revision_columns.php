<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intervention_types', function (Blueprint $table) {
            $table->unsignedTinyInteger('escalation_step')->nullable();
        });

        Schema::table('assessment_items', function (Blueprint $table) {
            $table->string('exam_kind', 20)->nullable();
        });

        // A one-term elective runs in this term only. Null = all terms.
        Schema::table('class_offerings', function (Blueprint $table) {
            $table->foreignId('grading_period_id')->nullable()->constrained()->restrictOnDelete();
        });

        foreach (['One-on-One Consultation' => 1, 'Remedial Classes' => 2, 'Parent Conference' => 3] as $name => $step) {
            DB::table('intervention_types')->where('name', $name)->update(['escalation_step' => $step]);
        }

        // Grade descriptors, only for schemes that have none yet.
        $descriptors = ['0.00' => 'Emerging', '65.00' => 'Developing', '75.00' => 'Connecting', '80.00' => 'Benchmarking', '90.00' => 'Advancing'];

        foreach (DB::table('grading_schemes')->where('is_default', true)->pluck('id') as $schemeId) {
            if (DB::table('grade_scale_rows')->where('grading_scheme_id', $schemeId)->where('type', 'descriptor')->exists()) {
                continue;
            }

            foreach ($descriptors as $min => $label) {
                DB::table('grade_scale_rows')->insert([
                    'grading_scheme_id' => $schemeId,
                    'type' => 'descriptor',
                    'min_score' => $min,
                    'descriptive_equivalent' => $label,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('class_offerings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grading_period_id');
        });
        Schema::table('assessment_items', function (Blueprint $table) {
            $table->dropColumn('exam_kind');
        });
        Schema::table('intervention_types', function (Blueprint $table) {
            $table->dropColumn('escalation_step');
        });
    }
};
