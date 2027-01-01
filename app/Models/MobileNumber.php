<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person's own number for grade texts: confirmed by code, then consented to. */
class MobileNumber extends Model
{
    use Audited;

    // Placeholder wording until the school supplies its privacy notice.
    public const CONSENT_TEXT = 'I agree that the school may send grades and academic status to this number by text message. I can withdraw this at any time.';

    protected $fillable = ['user_id', 'number', 'code_hash', 'code_expires_at', 'code_attempts', 'verified_at', 'consented_at', 'consent_text'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['code_expires_at' => 'datetime', 'code_attempts' => 'integer', 'verified_at' => 'datetime', 'consented_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The number grade texts may go to, or null without a confirmed number and consent. */
    public static function textable(?int $userId): ?string
    {
        return $userId === null ? null : static::query()
            ->where('user_id', $userId)
            ->whereNotNull('verified_at')
            ->whereNotNull('consented_at')
            ->value('number');
    }
}
