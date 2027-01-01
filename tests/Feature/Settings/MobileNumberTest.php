<?php

use App\Contracts\SmsGateway;
use App\Jobs\DeliverSms;
use App\Models\MobileNumber;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\TemplateRenderer;

require_once __DIR__.'/../Notifications/MobileHelpers.php';

function fakeSmsGateway(): SmsGateway
{
    $gateway = new class implements SmsGateway
    {
        public array $sent = [];

        public function send(string $to, string $message): void
        {
            $this->sent[] = [$to, $message];
        }
    };
    app()->instance(SmsGateway::class, $gateway);

    return $gateway;
}

it('confirms a number by code and texts only after consent', function () {
    $gateway = fakeSmsGateway();
    $user = User::factory()->create(['role' => 'guardian']);

    $this->actingAs($user)->post(route('mobile.store'), ['number' => '09171234567'])->assertSessionHasNoErrors();
    preg_match('/\d{6}/', $gateway->sent[0][1], $match);

    $this->actingAs($user)->post(route('mobile.verify'), ['code' => $match[0] === '000000' ? '111111' : '000000'])
        ->assertSessionHasErrors('code');
    $this->actingAs($user)->post(route('mobile.verify'), ['code' => $match[0]])->assertSessionHasNoErrors();

    expect(MobileNumber::textable($user->id))->toBeNull();

    $this->actingAs($user)->patch(route('mobile.consent'), ['agree' => true])->assertSessionHasNoErrors();
    expect(MobileNumber::textable($user->id))->toBe('+639171234567');

    // A new number starts over.
    $this->actingAs($user)->post(route('mobile.store'), ['number' => '09179998888']);
    expect(MobileNumber::textable($user->id))->toBeNull();
});

it('is only for students and parents', function () {
    $this->actingAs(User::factory()->create(['role' => 'teacher']))->get(route('mobile.edit'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'student']))->get(route('mobile.edit'))->assertOk();
});

it('does not send a queued text after consent is withdrawn', function () {
    $gateway = fakeSmsGateway();
    $notification = UserNotification::factory()->create();
    textableNumber($notification->user_id)->update(['consented_at' => null]);
    $delivery = NotificationDelivery::factory()->create(['user_notification_id' => $notification->id]);

    (new DeliverSms($delivery->id))->handle($gateway, app(TemplateRenderer::class));

    expect($gateway->sent)->toBeEmpty()
        ->and($delivery->fresh()->status->value)->toBe('skipped');
});
