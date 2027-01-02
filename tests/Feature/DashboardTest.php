<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users are forwarded from the dashboard to their role home', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect($user->role->home());
});

test('the admin home shows the dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('dashboard')->has('tasks', 0));
});

test('the escalation steps have their own page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.escalation-steps'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/escalation-steps/index')->has('steps', 3));
});
