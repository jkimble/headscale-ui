<?php

use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Mail\TestEmail;
use App\Models\Activity;
use App\Models\MailSetting;
use App\Models\User;
use App\Services\MailSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function mailForm(array $overrides = []): array
{
    return [
        'host' => 'smtp.mailgun.org',
        'port' => 587,
        'username' => 'postmaster@example.test',
        'password' => 'new-secret',
        'fromAddress' => 'headscale@example.test',
        'fromName' => 'Headscale UI',
        'digestTo' => 'admin@example.test',
        'digestDays' => 10,
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

test('the page needs a confirmed password', function () {
    $this->withSession(['auth.password_confirmed_at' => 0])
        ->get(route('mail.edit'))
        ->assertRedirect(route('password.confirm'));
});

test('guests cannot reach the page', function () {
    auth()->logout();

    $this->get(route('mail.edit'))->assertRedirect(route('login'));
});

test('the page starts from the environment settings', function () {
    config([
        'mail.mailers.smtp.host' => 'env.example.test',
        'mail.mailers.smtp.port' => 2525,
        'mail.mailers.smtp.password' => 'env-secret',
        'headscale.digest.to' => 'env@example.test',
    ]);

    $this->get(route('mail.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/mail')
        ->where('source', 'environment')
        ->where('host', 'env.example.test')
        ->where('port', 2525)
        ->where('hasPassword', true)
        ->where('digestTo', 'env@example.test')
        ->where('digestSchedule', '08:00 UTC')
        ->missing('password')
    );
});

test('saved settings replace the environment on the page', function () {
    MailSetting::factory()->create(['host' => 'saved.example.test']);

    $this->get(route('mail.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('source', 'saved')
        ->where('host', 'saved.example.test')
    );
});

test('the password never reaches the page', function () {
    MailSetting::factory()->create(['password' => 'smtp-secret']);

    $this->get(route('mail.edit'))->assertDontSee('smtp-secret');
});

test('saving stores the settings and encrypts the password', function () {
    $this->put(route('mail.update'), mailForm())->assertRedirect();

    $saved = MailSetting::query()->sole();

    expect($saved->host)->toBe('smtp.mailgun.org')
        ->and($saved->password)->toBe('new-secret')
        ->and(DB::table('mail_settings')->value('password'))->not->toContain('new-secret');
});

test('saving twice keeps one row', function () {
    $this->put(route('mail.update'), mailForm());
    $this->put(route('mail.update'), mailForm(['host' => 'smtp.example.test']));

    expect(MailSetting::query()->sole()->host)->toBe('smtp.example.test');
});

test('a blank password keeps the saved one', function () {
    MailSetting::factory()->create(['password' => 'kept-secret']);

    $this->put(route('mail.update'), mailForm(['password' => '']));

    expect(MailSetting::query()->sole()->password)->toBe('kept-secret');
});

test('a first save with a blank password keeps the environment password', function () {
    config(['mail.mailers.smtp.password' => 'env-secret']);

    $this->put(route('mail.update'), mailForm(['password' => '']));

    expect(MailSetting::query()->sole()->password)->toBe('env-secret');
});

test('a blank username clears the password', function () {
    MailSetting::factory()->create(['password' => 'old-secret']);

    $this->put(route('mail.update'), mailForm(['username' => '', 'password' => '']));

    expect(MailSetting::query()->sole())
        ->username->toBeNull()
        ->password->toBeNull();
});

test('saving is logged without the password', function () {
    $this->put(route('mail.update'), mailForm());

    $activity = Activity::query()->sole();

    expect($activity->action)->toBe(ActivityAction::MailSettingsSaved)
        ->and($activity->summary)->toBe('smtp.mailgun.org')
        ->and(json_encode($activity->toArray()))->not->toContain('new-secret');
});

test('invalid settings are refused', function (array $override, string $field) {
    $this->put(route('mail.update'), mailForm($override))->assertInvalid($field);

    expect(MailSetting::query()->count())->toBe(0);
})->with([
    'a url as the host' => [['host' => 'https://smtp.example.test'], 'host'],
    'no host' => [['host' => ''], 'host'],
    'a port too high' => [['port' => 70000], 'port'],
    'a bad from address' => [['fromAddress' => 'nope'], 'fromAddress'],
    'a bad recipient' => [['digestTo' => 'nope'], 'digestTo'],
    'too many days' => [['digestDays' => 366], 'digestDays'],
]);

test('saving needs a confirmed password', function () {
    $this->withSession(['auth.password_confirmed_at' => 0])
        ->put(route('mail.update'), mailForm())
        ->assertRedirect(route('password.confirm'));

    expect(MailSetting::query()->count())->toBe(0);
});

test('resetting goes back to the environment', function () {
    MailSetting::factory()->create();

    $this->delete(route('mail.destroy'))->assertRedirect();

    expect(MailSetting::query()->count())->toBe(0)
        ->and(Activity::query()->sole()->action)->toBe(ActivityAction::MailSettingsReset);
});

test('saved settings point the mailer at the saved server', function () {
    config(['mail.default' => 'log']);
    MailSetting::factory()->create(['host' => 'saved.example.test', 'port' => 465]);

    app(MailSettings::class)->apply();

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('saved.example.test')
        ->and(config('mail.mailers.smtp.port'))->toBe(465)
        ->and(config('mail.from.address'))->toBe('headscale@example.test');
});

test('with nothing saved the environment settings stay', function () {
    config(['mail.default' => 'log']);

    app(MailSettings::class)->apply();

    expect(config('mail.default'))->toBe('log');
});

test('a test email goes to the chosen address', function () {
    Mail::fake();
    MailSetting::factory()->create();

    $this->post(route('mail.test'), ['to' => 'someone@example.test'])->assertRedirect();

    Mail::assertSent(TestEmail::class, fn (TestEmail $mail) => $mail->hasTo('someone@example.test'));
    expect(Activity::query()->sole()->action)->toBe(ActivityAction::TestEmailSent);
});

test('a test email needs a mail server', function () {
    Mail::fake();
    config(['mail.default' => 'log']);

    $this->post(route('mail.test'), ['to' => 'someone@example.test'])->assertInvalid('to');

    Mail::assertNothingSent();
});

test('a mail server failure is shown and logged', function () {
    config(['mail.default' => 'smtp']);
    Mail::shouldReceive('to')->andThrow(new TransportException('Connection refused'));

    $this->post(route('mail.test'), ['to' => 'someone@example.test'])
        ->assertInvalid(['to' => 'Connection refused']);

    expect(Activity::query()->sole())
        ->result->toBe(ActivityResult::Failed)
        ->message->toBe('Connection refused');
});

test('test emails are rate limited', function () {
    Mail::fake();
    MailSetting::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->post(route('mail.test'), ['to' => 'someone@example.test']);
    }

    $this->post(route('mail.test'), ['to' => 'someone@example.test'])->assertTooManyRequests();
});
