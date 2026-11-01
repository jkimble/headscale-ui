<?php

use App\Models\User;
use App\Services\Headscale\ConfiguredApiKey;
use Inertia\Testing\AssertableInertia;

test('guests can not see the connection settings', function () {
    $this->get(route('headscale.show'))->assertRedirect(route('login'));
});

test('it shows the connection with only the key prefix', function () {
    config(['headscale.key' => 'hskey-api-abcdefghijkl-'.str_repeat('s', 64)]);

    $this->actingAs(User::factory()->create())
        ->get(route('headscale.show'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/headscale')
            ->where('url', 'https://headscale.test')
            ->where('keyPrefix', 'hskey-api-abcdefghijkl-***')
            ->where('pollMs', 8000))
        ->assertDontSee(str_repeat('s', 64));
});

test('the prefix is read from new and legacy keys', function (?string $key, ?string $prefix) {
    config(['headscale.key' => $key]);

    expect(app(ConfiguredApiKey::class)->displayPrefix())->toBe($prefix);
})->with([
    'new' => ['hskey-api-abcdefghijkl-'.str_repeat('s', 64), 'hskey-api-abcdefghijkl-***'],
    'prefix ending in a dash' => ['hskey-api-abcdefghijk--'.str_repeat('s', 64), 'hskey-api-abcdefghijk--***'],
    'legacy' => ['abcdefg.'.str_repeat('s', 32), 'abcdefg***'],
    'empty' => ['', null],
    'missing' => [null, null],
]);
