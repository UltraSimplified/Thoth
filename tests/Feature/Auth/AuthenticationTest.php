<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\AppSettings;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the login page to guests', function () {
    $this->get(route('login'))->assertOk();
});

it('shows guests the System theme without reading any member\'s settings', function () {
    $member = User::factory()->create();
    Setting::factory()->for($member)->create(['key' => AppSettings::THEME, 'value' => 'dark']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<meta name="theme-preference" content="system">', false)
        ->assertInertia(fn (Assert $page) => $page->where('theme', 'system'));
});

it('logs a user in with valid credentials', function () {
    $user = User::factory()->create(['password' => bcrypt('password')]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('today'));
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create(['password' => bcrypt('password')]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

it('logs a user out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
