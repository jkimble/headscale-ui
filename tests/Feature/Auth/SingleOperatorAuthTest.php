<?php

use App\Models\User;

test('self-service account routes do not exist', function (string $method, string $uri) {
    $this->call($method, $uri)->assertNotFound();
})->with([
    'registration page' => ['GET', '/register'],
    'registration submit' => ['POST', '/register'],
    'forgot password page' => ['GET', '/forgot-password'],
    'forgot password submit' => ['POST', '/forgot-password'],
    'reset password page' => ['GET', '/reset-password/some-token'],
    'reset password submit' => ['POST', '/reset-password'],
    'email verification notice' => ['GET', '/email/verify'],
    'email verification resend' => ['POST', '/email/verification-notification'],
]);

test('the root url leads guests to the login page', function () {
    $this->followingRedirects()
        ->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/login'));
});

test('an admin with an unverified email can still reach the dashboard', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
