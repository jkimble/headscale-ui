<?php

use App\Exceptions\HeadscaleException;
use App\Models\User;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.debug' => false]);
});

test('a missing page renders the app error page', function () {
    $this->get('/does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/status')
            ->where('status', 404)
        );
});

test('a server error renders the app error page without details', function () {
    Route::get('/boom', fn () => throw new RuntimeException('secret detail'));

    $this->get('/boom')
        ->assertServerError()
        ->assertDontSee('secret detail')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('errors/status')
            ->where('status', 500)
        );
});

test('an expired session returns to the page with a message', function () {
    Route::middleware('web')->post('/expired', fn () => throw new TokenMismatchException);

    $this->from('/dashboard')
        ->post('/expired')
        ->assertRedirect('/dashboard');
});

test('headscale failures keep their own error page', function () {
    $this->actingAs(User::factory()->create());

    $this->mock(HeadscaleClient::class)
        ->shouldReceive('getNode')
        ->andThrow(new HeadscaleException('Headscale is down.'));

    $this->get('/devices/1')
        ->assertServiceUnavailable()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('errors/headscale'));
});

test('debug mode keeps the framework error page', function () {
    config(['app.debug' => true]);

    $this->get('/does-not-exist')
        ->assertNotFound()
        ->assertDontSee('errors/status');
});

test('api routes keep json errors', function () {
    $this->getJson('/api/does-not-exist')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
