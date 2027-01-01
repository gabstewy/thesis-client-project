<?php

namespace App\Http\Controllers\Settings;

use App\Contracts\SmsGateway;
use App\Http\Controllers\Controller;
use App\Models\MobileNumber;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Students and parents register their own number for grade texts. */
class MobileNumberController extends Controller
{
    private const CODE_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    public function edit(Request $request): Response
    {
        $mobile = $this->own($request);

        return Inertia::render('settings/mobile', [
            'number' => $mobile?->number,
            'verified' => $mobile?->verified_at !== null,
            'consentedAt' => $mobile?->consented_at?->toDateString(),
            'codePending' => $mobile?->code_hash !== null,
            'consentText' => MobileNumber::CONSENT_TEXT,
        ]);
    }

    /** Save the number and send a code to it. */
    public function store(Request $request, SmsGateway $gateway): RedirectResponse
    {
        $data = $request->validate(['number' => ['required', 'string', 'max:30']]);
        $number = PhoneNumber::normalize($data['number']);

        if ($number === null) {
            throw ValidationException::withMessages(['number' => 'Enter a Philippine mobile number, for example 09171234567.']);
        }

        $mobile = MobileNumber::query()->firstOrNew(['user_id' => $request->user()->id]);

        if ($mobile->number === $number && $mobile->verified_at !== null) {
            throw ValidationException::withMessages(['number' => 'This number is already confirmed.']);
        }

        $code = (string) random_int(100000, 999999);

        // A different number starts over: it is not confirmed and has no consent.
        $mobile->fill([
            'number' => $number,
            'code_hash' => Hash::make($code),
            'code_expires_at' => now()->addMinutes(self::CODE_MINUTES),
            'code_attempts' => 0,
            'verified_at' => null,
            'consented_at' => null,
            'consent_text' => null,
        ])->save();

        $gateway->send($number, "Your SPMS confirmation code is {$code}. It expires in ".self::CODE_MINUTES.' minutes.');

        return back();
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $mobile = $this->own($request);

        if ($mobile?->code_hash === null
            || $mobile->code_expires_at->isPast()
            || $mobile->code_attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => 'This code is no longer valid. Send a new one.']);
        }

        if (! Hash::check($data['code'], $mobile->code_hash)) {
            $mobile->increment('code_attempts');

            throw ValidationException::withMessages(['code' => 'That code is not correct.']);
        }

        $mobile->update(['verified_at' => now(), 'code_hash' => null, 'code_expires_at' => null]);

        return back();
    }

    public function consent(Request $request): RedirectResponse
    {
        $agree = $request->validate(['agree' => ['required', 'boolean']])['agree'];
        $mobile = $this->own($request);

        if ($mobile?->verified_at === null) {
            throw ValidationException::withMessages(['agree' => 'Confirm your number first.']);
        }

        $mobile->update([
            'consented_at' => $agree ? now() : null,
            'consent_text' => $agree ? MobileNumber::CONSENT_TEXT : null,
        ]);

        return back();
    }

    private function own(Request $request): ?MobileNumber
    {
        return MobileNumber::query()->where('user_id', $request->user()->id)->first();
    }
}
