<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initial_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('grading_period_id')->constrained()->restrictOnDelete();
            $table->date('release_on');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'grading_period_id']);
        });

        // What was shown on the release date. Later scores do not change it.
        Schema::create('initial_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initial_release_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->decimal('grade', 5, 2);
            $table->string('status_color')->nullable();
            $table->string('status_label')->nullable();
            $table->string('descriptor')->nullable();
            $table->timestamps();
            $table->unique(['class_period_id', 'enrollment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('initial_grades');
        Schema::dropIfExists('initial_releases');
    }
};
