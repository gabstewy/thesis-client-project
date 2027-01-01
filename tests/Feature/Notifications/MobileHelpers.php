<?php

use App\Models\MobileNumber;
use App\Models\User;

/** Give a user a confirmed number with consent to grade texts. */
function textableNumber(User|int $user, string $number = '+639171234567'): MobileNumber
{
    return MobileNumber::create([
        'user_id' => $user instanceof User ? $user->id : $user,
        'number' => $number,
        'verified_at' => now(),
        'consented_at' => now(),
        'consent_text' => MobileNumber::CONSENT_TEXT,
    ]);
}
