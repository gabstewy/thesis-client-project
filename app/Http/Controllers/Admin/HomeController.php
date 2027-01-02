<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClassPeriodStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\InitialRelease;
use App\Models\NotificationDelivery;
use Inertia\Inertia;
use Inertia\Response;

/** The admin's first screen: what is waiting, then where to go. */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $tasks = [
            [ClassPeriod::query()->where('status', ClassPeriodStatus::Submitted)->count(), 'Terms waiting for approval', '/admin/class-periods'],
            [InitialRelease::query()->whereNull('released_at')->whereDate('release_on', '<=', today()->toDateString())->count(), 'Initial grade releases that are due', '/admin/release-settings'],
            [ClassOffering::query()->whereNull('teacher_id')->whereHas('semester', fn ($query) => $query->where('is_current', true))->count(), 'Classes this semester without a teacher', '/admin/class-offerings'],
            [NotificationDelivery::query()->where('channel', NotificationChannel::Sms)->where('status', NotificationDeliveryStatus::Failed)->count(), 'Text messages that failed', '/admin/notification-deliveries'],
        ];

        return Inertia::render('dashboard', [
            'tasks' => collect($tasks)
                ->filter(fn (array $task) => $task[0] > 0)
                ->map(fn (array $task) => ['count' => $task[0], 'label' => $task[1], 'href' => $task[2]])
                ->values(),
        ]);
    }
}
