<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubjectSet extends Model
{
    use Audited;

    protected $fillable = ['name'];

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_set_subject');
    }
}
