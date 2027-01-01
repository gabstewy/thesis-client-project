<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InitialGrade extends Model
{
    protected $fillable = ['initial_release_id', 'class_period_id', 'enrollment_id', 'grade', 'status_color', 'status_label', 'descriptor'];

    protected function casts(): array
    {
        return ['grade' => 'decimal:2'];
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(InitialRelease::class, 'initial_release_id');
    }

    public function classPeriod(): BelongsTo
    {
        return $this->belongsTo(ClassPeriod::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
