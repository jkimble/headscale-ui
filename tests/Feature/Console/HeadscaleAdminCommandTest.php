<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it creates the admin with the prompted password', function () {
    $this->artisan('headscale:admin', ['email' => 'admin@example.com'])
        ->expectsQuestion('Password', 'correct-horse-battery')
        ->expectsQuestion('Confirm password', 'correct-horse-battery')
        ->assertSuccessful();

    $admin = User::sole();

    expect($admin->email)->toBe('admin@example.com')
        ->and($admin->name)->toBe('Admin')
        ->and(Hash::check('correct-horse-battery', $admin->password))->toBeTrue();
});

test('the created admin can log in', function () {
    $this->artisan('headscale:admin', ['email' => 'admin@example.com'])
        ->expectsQuestion('Password', 'correct-horse-battery')
        ->expectsQuestion('Confirm password', 'correct-horse-battery');

    $this->post(route('login.store'), [
        'email' => 'admin@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $this->assertAuthenticated();
});

test('rerunning it for the existing admin resets the password', function () {
    $admin = User::factory()->create(['email' => 'admin@example.com', 'name' => 'Operator']);

    $this->artisan('headscale:admin', ['email' => 'admin@example.com'])
        ->expectsQuestion('Password', 'a-brand-new-password')
        ->expectsQuestion('Confirm password', 'a-brand-new-password')
        ->assertSuccessful();

    expect(User::count())->toBe(1)
        ->and($admin->refresh()->name)->toBe('Operator')
        ->and(Hash::check('a-brand-new-password', $admin->password))->toBeTrue();
});

test('it refuses to create a second admin', function () {
    $admin = User::factory()->create(['email' => 'admin@example.com']);

    $this->artisan('headscale:admin', ['email' => 'other@example.com'])
        ->expectsOutputToContain('admin@example.com')
        ->assertFailed();

    expect(User::count())->toBe(1)
        ->and(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

test('it rejects an invalid email', function () {
    $this->artisan('headscale:admin', ['email' => 'not-an-email'])
        ->assertFailed();

    expect(User::count())->toBe(0);
});

test('it rejects a password that does not meet the password rules', function () {
    $this->artisan('headscale:admin', ['email' => 'admin@example.com'])
        ->expectsQuestion('Password', 'short')
        ->expectsOutputToContain('at least 8 characters')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

test('it rejects a confirmation that does not match', function () {
    $this->artisan('headscale:admin', ['email' => 'admin@example.com'])
        ->expectsQuestion('Password', 'correct-horse-battery')
        ->expectsQuestion('Confirm password', 'something-else')
        ->expectsOutputToContain('The passwords do not match.')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
