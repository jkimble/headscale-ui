<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Support\Header;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Point the app at the http driver, whose requests each test then fakes.
 */
function useHeadscaleHttpDriver(): void
{
    config(['headscale.driver' => 'http']);

    app()->forgetInstance(HeadscaleClient::class);
}

/**
 * Load a response captured from a real headscale server, with its names and
 * keys replaced.
 *
 * @return array<string, mixed>
 */
function headscaleFixture(string $name): array
{
    return json_decode((string) file_get_contents(__DIR__."/Fixtures/headscale/{$name}.json"), true);
}

/**
 * Build the headers of a partial reload, as sent for deferred props and polling.
 *
 * @return array<string, string>
 */
function partialReloadHeaders(string $component, string $only): array
{
    return [
        Header::INERTIA => 'true',
        Header::VERSION => (string) (new HandleInertiaRequests)->version(request()),
        Header::PARTIAL_COMPONENT => $component,
        Header::PARTIAL_ONLY => $only,
    ];
}

/**
 * Build a v1Node payload shaped like a real headscale response.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function nodePayload(array $overrides = []): array
{
    return [
        'id' => '7',
        'machineKey' => 'mkey:abc',
        'nodeKey' => 'nodekey:abc',
        'discoKey' => 'discokey:abc',
        'ipAddresses' => ['100.64.0.7', 'fd7a:115c:a1e0::7'],
        'name' => 'nas',
        'givenName' => 'nas',
        'user' => userPayload(),
        'lastSeen' => '2026-10-30T09:33:17.123456789Z',
        'expiry' => null,
        'createdAt' => '2026-01-02T03:04:05Z',
        'preAuthKey' => null,
        'registerMethod' => 'REGISTER_METHOD_AUTH_KEY',
        'online' => true,
        'approvedRoutes' => [],
        'availableRoutes' => [],
        'subnetRoutes' => [],
        'tags' => [],
        ...$overrides,
    ];
}

/**
 * Build a v1User payload shaped like a real headscale response.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function userPayload(array $overrides = []): array
{
    return [
        'id' => '3',
        'name' => 'alice',
        'displayName' => 'Alice',
        'email' => 'alice@example.com',
        'createdAt' => '2026-01-01T00:00:00Z',
        'provider' => '',
        'providerId' => '',
        'profilePicUrl' => '',
        ...$overrides,
    ];
}
