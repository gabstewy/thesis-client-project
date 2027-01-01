<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InitialRelease extends Model
{
    use Audited;

    protected $fillable = ['semester_id', 'grading_period_id', 'release_on', 'released_at'];

    protected function casts(): array
    {
        return ['release_on' => 'date', 'released_at' => 'datetime'];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function gradingPeriod(): BelongsTo
    {
        return $this->belongsTo(GradingPeriod::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(InitialGrade::class);
    }
}
