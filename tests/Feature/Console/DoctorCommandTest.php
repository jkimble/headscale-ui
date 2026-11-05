<?php

use App\Mail\TestEmail;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

/**
 * The prefix headscale lists for the key below, which is how the doctor
 * recognises the app's own key in the server's list.
 */
const DOCTOR_KEY = 'hskey-api-abcdefabcdef-secret';

const DOCTOR_KEY_PREFIX = 'hskey-api-abcdefabcdef-***';

beforeEach(function () {
    config([
        'headscale.key' => DOCTOR_KEY,
        'headscale.base_domain' => 'example.ts.net',
    ]);

    useHeadscaleHttpDriver();

    User::factory()->create();
});

/**
 * Fake a server where everything is in order, overriding the endpoints a test
 * is about.
 *
 * @param  array<string, mixed>  $overrides
 */
function fakeHealthyServer(array $overrides = []): void
{
    Http::fake([
        'headscale.test/api/v1/health' => Http::response(['databaseConnectivity' => true]),
        'headscale.test/api/v1/node' => Http::response(['nodes' => [nodePayload()]]),
        'headscale.test/api/v1/user' => Http::response(['users' => [userPayload()]]),
        'headscale.test/api/v1/preauthkey' => Http::response(['preAuthKeys' => []]),
        'headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [[
            'id' => '1',
            'prefix' => DOCTOR_KEY_PREFIX,
            'expiration' => now()->addDays(90)->toIso8601ZuluString(),
        ]]]),
        'headscale.test/api/v1/policy' => Http::response([
            'policy' => '{"acls":[]}',
            'updatedAt' => now()->toIso8601ZuluString(),
        ]),
        ...$overrides,
    ]);
}

test('a working deployment passes, reporting what it found', function () {
    fakeHealthyServer();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('1 device, 1 user, 0 pre-auth keys')
        ->expectsOutputToContain('expires in 90 days')
        ->expectsOutputToContain('Kept in the database')
        ->expectsOutputToContain('example.ts.net')
        ->assertSuccessful();
});

test('an unreachable server fails, and says which checks it could not run', function () {
    fakeHealthyServer(['headscale.test/api/v1/health' => fn () => throw new ConnectionException('timed out')]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('Skipped the API key, tailnet and policy')
        ->assertFailed();
});

test('a key the server does not list fails, because every page will be empty', function () {
    fakeHealthyServer(['headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [[
        'id' => '2',
        'prefix' => 'hskey-api-somethingelse-***',
        'expiration' => now()->addDays(90)->toIso8601ZuluString(),
    ]]])]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain("doesn't list ".DOCTOR_KEY_PREFIX)
        ->assertFailed();
});

test('a key close to expiry warns without failing', function () {
    fakeHealthyServer(['headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [[
        'id' => '1',
        'prefix' => DOCTOR_KEY_PREFIX,
        'expiration' => now()->addDays(3)->toIso8601ZuluString(),
    ]]])]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('Create a replacement before it does')
        ->assertSuccessful();
});

test('an expired key fails', function () {
    fakeHealthyServer(['headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [[
        'id' => '1',
        'prefix' => DOCTOR_KEY_PREFIX,
        'expiration' => now()->subDay()->toIso8601ZuluString(),
    ]]])]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('expired')
        ->assertFailed();
});

test('a policy kept in a file warns that it cannot be edited here', function () {
    fakeHealthyServer(['headscale.test/api/v1/policy' => Http::response(['policy' => '{"acls":[]}'])]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('Comes from a file')
        ->assertSuccessful();
});

test('a missing policy file fails, because headscale is rejecting policy requests', function () {
    fakeHealthyServer(['headscale.test/api/v1/policy' => Http::response(
        ['code' => 2, 'message' => 'reading policy from path /etc/headscale/acl.hujson'],
        500,
    )]);

    $this->artisan('headscale:doctor')->assertFailed();
});

test('the fake driver warns and leaves the server alone', function () {
    config(['headscale.driver' => 'fake']);

    Http::preventStrayRequests();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('fake, so every page shows made-up data')
        ->expectsOutputToContain('Not checked, because the fake driver is on')
        ->assertSuccessful();
});

test('missing server settings fail before anything is requested', function () {
    config(['headscale.url' => '', 'headscale.key' => null]);

    Http::preventStrayRequests();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('must both be set')
        ->assertFailed();
});

test('no admin account fails, because nobody can log in', function () {
    User::query()->delete();

    fakeHealthyServer();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('nobody can log in')
        ->assertFailed();
});

test('debug output turned on outside local fails', function () {
    config(['app.env' => 'production', 'app.debug' => true]);

    fakeHealthyServer();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('Set APP_DEBUG=false')
        ->assertFailed();
});

test('jobs waiting with no worker warn', function () {
    config(['queue.default' => 'database']);

    fakeHealthyServer();

    DB::table('jobs')->insert([
        'queue' => 'default',
        'payload' => '{}',
        'attempts' => 0,
        'available_at' => now()->subMinutes(30)->getTimestamp(),
        'created_at' => now()->subMinutes(30)->getTimestamp(),
    ]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('Bulk actions need php artisan queue:work running')
        ->assertSuccessful();
});

test('a queue it cannot inspect is named rather than guessed at', function () {
    config(['queue.default' => 'sync']);

    fakeHealthyServer();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain("sync, which this check can't look inside")
        ->assertSuccessful();
});

test('saved mail settings are reported instead of the environment', function () {
    fakeHealthyServer();

    MailSetting::factory()->create(['host' => 'smtp.example.com', 'port' => 587]);

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain('smtp.example.com:587, from the settings page')
        ->assertSuccessful();
});

test('it sends a test email when asked', function () {
    fakeHealthyServer();

    Mail::fake();

    $this->artisan('headscale:doctor', ['--mail-to' => 'admin@example.com'])
        ->expectsOutputToContain('Sent to admin@example.com')
        ->assertSuccessful();

    Mail::assertSent(TestEmail::class, fn (TestEmail $mail): bool => $mail->hasTo('admin@example.com'));
});

test('a mail server that refuses the test email fails the run', function () {
    fakeHealthyServer();

    Mail::shouldReceive('to->send')->andThrow(new TransportException('mailbox unavailable'));

    $this->artisan('headscale:doctor', ['--mail-to' => 'admin@example.com'])
        ->expectsOutputToContain('The mail server refused it: mailbox unavailable')
        ->assertFailed();
});

test('the report names the api key only by its prefix', function () {
    fakeHealthyServer();

    $this->artisan('headscale:doctor')
        ->expectsOutputToContain(DOCTOR_KEY_PREFIX)
        ->doesntExpectOutputToContain(DOCTOR_KEY)
        ->assertSuccessful();
});
