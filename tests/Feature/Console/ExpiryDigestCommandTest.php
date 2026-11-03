<?php

use App\Mail\ExpiryDigest;
use App\Models\MailSetting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();

    useHeadscaleHttpDriver();
});

/**
 * @param  list<array<string, mixed>>  $nodes
 */
function fakeDigestServer(array $nodes = []): void
{
    Http::fake([
        'headscale.test/api/v1/node' => Http::response(['nodes' => $nodes]),
        'headscale.test/api/v1/user' => Http::response(['users' => []]),
        'headscale.test/api/v1/preauthkey' => Http::response(['preAuthKeys' => []]),
        'headscale.test/api/v1/apikey' => Http::response(['apiKeys' => [
            ['id' => '1', 'prefix' => 'hskey-api-aaaaaaaaaaaa-***', 'expiration' => now()->addDays(2)->toIso8601ZuluString()],
        ]]),
    ]);
}

test('it mails what expires soon and leaves out everything else', function () {
    config(['headscale.digest.to' => 'admin@example.com']);

    fakeDigestServer([
        nodePayload(['id' => '1', 'givenName' => 'phone', 'expiry' => now()->addDay()->toIso8601ZuluString()]),
        nodePayload(['id' => '2', 'givenName' => 'router', 'availableRoutes' => ['10.0.0.0/24']]),
    ]);

    $this->artisan('headscale:expiry-digest')->assertSuccessful();

    Mail::assertSent(ExpiryDigest::class, function (ExpiryDigest $mail): bool {
        $rendered = $mail->render();

        return $mail->hasTo('admin@example.com')
            && count($mail->items) === 2
            && str_contains($rendered, 'phone')
            && str_contains($rendered, 'hskey-api-aaaaaaaaaaaa-***')
            && ! str_contains($rendered, 'router');
    });
});

test('nothing is mailed when nothing expires', function () {
    config(['headscale.digest.to' => 'admin@example.com']);

    Http::fake(['headscale.test/api/v1/*' => Http::response([])]);

    $this->artisan('headscale:expiry-digest')
        ->expectsOutputToContain('Nothing expires')
        ->assertSuccessful();

    Mail::assertNothingSent();
});

test('it skips quietly with no recipient and never calls headscale', function () {
    config(['headscale.digest.to' => null]);

    Http::fake();

    $this->artisan('headscale:expiry-digest')
        ->expectsOutputToContain('No digest recipient')
        ->assertSuccessful();

    Http::assertNothingSent();
    Mail::assertNothingSent();
});

test('the days option overrides the configured look-ahead', function () {
    config(['headscale.digest.to' => 'admin@example.com', 'headscale.digest.days' => 1]);

    Http::fake([
        'headscale.test/api/v1/node' => Http::response(['nodes' => [
            nodePayload(['expiry' => now()->addDays(10)->toIso8601ZuluString()]),
        ]]),
        'headscale.test/api/v1/*' => Http::response([]),
    ]);

    $this->artisan('headscale:expiry-digest')->assertSuccessful();
    Mail::assertNothingSent();

    $this->artisan('headscale:expiry-digest', ['--days' => 14])->assertSuccessful();
    Mail::assertSent(ExpiryDigest::class, fn (ExpiryDigest $mail): bool => $mail->days === 14);
});

test('an unreachable server fails the run so the scheduler can show it', function () {
    config(['headscale.digest.to' => 'admin@example.com']);

    Http::fake(fn () => throw new ConnectionException('down'));

    $this->artisan('headscale:expiry-digest')->assertFailed();

    Mail::assertNothingSent();
});

test('the digest is scheduled daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'headscale:expiry-digest'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 8 * * *')
        ->and($event->timezone)->toBe(config('app.schedule_timezone'));
});

test('the schedule timezone comes from the environment and falls back to UTC', function (?string $value, string $expected) {
    $value === null ? putenv('SCHEDULE_TIMEZONE') : putenv("SCHEDULE_TIMEZONE={$value}");

    try {
        expect((require config_path('app.php'))['schedule_timezone'])->toBe($expected);
    } finally {
        putenv('SCHEDULE_TIMEZONE');
    }
})->with([
    'unset' => [null, 'UTC'],
    'a known zone' => ['America/New_York', 'America/New_York'],
    'a typo' => ['America/New_Yrok', 'UTC'],
    'an abbreviation' => ['EST', 'UTC'],
]);

test('saved mail settings choose the recipient and how far to look', function () {
    fakeDigestServer();
    config(['headscale.digest.to' => 'env@example.test']);
    MailSetting::factory()->create(['digest_to' => 'saved@example.test', 'digest_days' => 3]);

    $this->artisan('headscale:expiry-digest')->assertSuccessful();

    Mail::assertSent(ExpiryDigest::class, fn (ExpiryDigest $mail) => $mail->hasTo('saved@example.test') && $mail->days === 3);
});

test('a blank saved recipient turns the digest off', function () {
    fakeDigestServer();
    config(['headscale.digest.to' => 'env@example.test']);
    MailSetting::factory()->create(['digest_to' => null]);

    $this->artisan('headscale:expiry-digest')->assertSuccessful();

    Mail::assertNothingSent();
});
