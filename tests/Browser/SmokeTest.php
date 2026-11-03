<?php

use App\Mail\TestEmail;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function signedInAdmin(): User
{
    $user = User::factory()->create();

    test()->actingAs($user);

    return $user;
}

test('an admin can sign in, approve a route and edit the policy', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();

    $page = visit('/login')
        ->type('email', $user->email)
        ->type('password', 'password')
        ->press('Log in')
        ->assertPathIs('/dashboard')
        ->assertSee('Needs attention')
        ->assertScript("document.documentElement.classList.contains('dark')");

    $page->navigate('/devices')
        ->assertSee('office-router')
        ->click('office-router')
        ->assertPathBeginsWith('/devices/')
        ->assertSee('Save routes');

    $page->navigate('/routes')
        ->assertSee('10.20.1.0/24')
        ->press('Approve')
        ->assertDontSee('10.20.1.0/24');

    $page->navigate('/policy')
        ->assertSee('Validate')
        ->fill('.cm-content', '{ "acls": [] }')
        ->press('Validate')
        ->press('Review and save')
        ->assertSee('Saving applies it to')
        ->press('Save policy')
        ->assertSee('Please confirm your')
        ->type('password', 'password')
        ->click('[data-test="confirm-password-button"]')
        ->assertPathIs('/policy')
        ->press('Review and save')
        ->press('Save policy')
        ->assertSee('Policy saved.')
        ->assertNoJavaScriptErrors();
});

test('keyboard shortcuts search and navigate', function () {
    signedInAdmin();

    visit('/devices')
        ->assertSee('office-router')
        ->keys('#app', '/')
        ->assertScript("document.activeElement?.dataset.shortcut === 'search'")
        ->keys('[data-shortcut="search"]', 'g')
        ->assertPathIs('/devices');

    visit('/devices')
        ->assertSee('office-router')
        ->keys('#app', ['g', 'u'])
        ->assertPathIs('/users')
        ->keys('#app', ['g', 'p'])
        ->assertPathIs('/policy')
        ->keys('#app', ['g', 'd'])
        ->assertPathIs('/devices')
        ->assertNoJavaScriptErrors();
});

test('a failed poll shows the app as unreachable and recovers', function () {
    config(['headscale.poll_ms' => 300]);
    signedInAdmin();

    $page = visit('/dashboard')->assertSee('Healthy');

    $page->script(<<<'JS'
        () => {
            window.realOpen = XMLHttpRequest.prototype.open;
            XMLHttpRequest.prototype.open = function (method, url, ...rest) {
                return window.realOpen.call(this, method, 'http://127.0.0.1:9/', ...rest);
            };
        }
    JS);

    $page->assertSee('App unreachable')->assertNoJavaScriptErrors();

    $page->script('() => { XMLHttpRequest.prototype.open = window.realOpen; }');

    $page->assertSee('Healthy')->assertDontSee('App unreachable');
});

test('an admin can set up mail and send a test email', function () {
    config(['session.driver' => 'database']);
    Mail::fake();
    signedInAdmin();

    visit('/settings/mail')
        ->assertSee('Please confirm your')
        ->type('password', 'password')
        ->click('[data-test="confirm-password-button"]')
        ->assertPathIs('/settings/mail')
        ->assertSee('Mail server')
        ->fill('#host', 'smtp.mailgun.org')
        ->fill('#from-address', 'headscale@example.test')
        ->fill('#from-name', 'Headscale UI')
        ->click('[data-test="save-mail-settings"]')
        ->assertSee('Mail settings saved.')
        ->assertScript("document.querySelector('#smtp-password').value === ''")
        ->fill('#test-to', 'someone@example.test')
        ->press('Send test email')
        ->assertSee('Test email sent.')
        ->press('Use environment settings')
        ->press('Delete saved settings')
        ->assertSee('Mail settings reset.')
        ->assertNoJavaScriptErrors();

    Mail::assertSent(TestEmail::class);
    expect(MailSetting::query()->count())->toBe(0);
});

test('every page fits a tablet with no errors', function (string $path, string $text) {
    signedInAdmin();

    visit($path)
        ->on()->iPadMini()
        ->assertSee($text)
        ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        ->assertNoJavaScriptErrors();
})->with([
    ['/dashboard', 'Needs attention'],
    ['/devices', 'office-router'],
    ['/register-device', 'Register a device'],
    ['/routes', '10.20.1.0/24'],
    ['/users', 'Users'],
    ['/pre-auth-keys', 'Pre-auth keys'],
    ['/api-keys', 'API keys'],
    ['/policy', 'Validate'],
    ['/maintenance', 'Maintenance'],
    ['/activity', 'Activity'],
    ['/settings/headscale', 'Headscale'],
]);
