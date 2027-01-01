<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_sets', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('subject_set_subject', function (Blueprint $table) {
            $table->foreignId('subject_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->primary(['subject_set_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_set_subject');
        Schema::dropIfExists('subject_sets');
    }
};
