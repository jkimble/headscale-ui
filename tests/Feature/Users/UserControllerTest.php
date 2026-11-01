<?php

use App\Enums\GrpcStatus;
use App\Exceptions\HeadscaleException;
use App\Models\User;
use App\Services\Headscale\FakeHeadscaleClient;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->headscale = new FakeHeadscaleClient;
});

test('guests cannot reach any user page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/users'],
    'show' => ['GET', '/users/1'],
    'store' => ['POST', '/users'],
    'rename' => ['POST', '/users/1/rename'],
    'delete' => ['DELETE', '/users/1'],
]);

test('the index counts each user\'s devices and keys', function () {
    $this->actingAs($this->admin)
        ->get(route('users.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('users/index')
            ->missing('users')
            ->loadDeferredProps('default', fn (AssertableInertia $reload) => $reload
                ->has('users', 4)
                ->where('users.0.user.name', 'alice')
                ->where('users.0.deviceCount', 5)
                ->where('users.0.preAuthKeyCount', 1)
                ->where('users.3.user.name', 'guest')
                ->where('users.3.deviceCount', 0)));
});

test('the show page lists only that user\'s devices and keys', function () {
    $this->actingAs($this->admin)
        ->get(route('users.show', '2'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('users/show')
            ->where('user.name', 'bob')
            ->where('user.provider', 'oidc')
            ->has('devices', 2)
            ->where('devices.0.user.id', '2')
            ->has('preAuthKeys', 1)
            ->where('preAuthKeys.0.user.id', '2'));
});

test('an unknown user shows a not found page', function () {
    $this->actingAs($this->admin)
        ->get(route('users.show', '999'))
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('errors/headscale'));
});

test('a user id the live server does not know is treated as not found', function () {
    useHeadscaleHttpDriver();

    Http::fake(['headscale.test/api/v1/user?id=999' => Http::response(['users' => []])]);

    $this->actingAs($this->admin)->get(route('users.show', '999'))->assertNotFound();
});

test('a user can be created', function () {
    $this->actingAs($this->admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'dana',
            'displayName' => 'Dana Lee',
            'email' => 'dana@example.com',
            'pictureUrl' => 'https://example.com/dana.png',
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHasNoErrors();

    $user = $this->headscale->listUsers(name: 'dana')[0];

    expect($user->displayName)->toBe('Dana Lee')
        ->and($user->email)->toBe('dana@example.com')
        ->and($user->profilePicUrl)->toBe('https://example.com/dana.png');
});

test('only a name is required', function () {
    $this->actingAs($this->admin)->post(route('users.store'), ['name' => 'dana'])->assertSessionHasNoErrors();

    expect($this->headscale->listUsers(name: 'dana'))->toHaveCount(1);
});

test('user names follow headscale\'s rules', function (string $name, string $message) {
    $this->actingAs($this->admin)
        ->post(route('users.store'), ['name' => $name])
        ->assertSessionHasErrors(['name' => $message]);
})->with([
    'too short' => ['a', 'The name field must be at least 2 characters.'],
    'starts with a number' => ['1dana', 'Start with a letter and use only letters, numbers, dots, hyphens, underscores and @.'],
    'contains a space' => ['da na', 'Start with a letter and use only letters, numbers, dots, hyphens, underscores and @.'],
    'two at signs' => ['dana@a@b', 'A user name can contain only one @.'],
]);

test('names headscale accepts pass', function (string $name) {
    $this->actingAs($this->admin)->post(route('users.store'), ['name' => $name])->assertSessionHasNoErrors();
})->with(['dana.lee', 'dana_lee', 'dana-lee', 'dana@example.com', 'dana2']);

test('a refused new user shows the reason on the name field', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), ['name' => 'alice'])
        ->assertSessionHasErrors(['name' => 'Creating user: user already exists']);
});

test('a user can be renamed', function () {
    $this->actingAs($this->admin)
        ->post(route('users.rename', '1'), ['name' => 'alicia'])
        ->assertSessionHasNoErrors();

    expect($this->headscale->listUsers(id: '1')[0]->name)->toBe('alicia');
});

test('headscale refuses to rename an oidc user and the reason is shown', function () {
    $this->actingAs($this->admin)
        ->post(route('users.rename', '2'), ['name' => 'robert'])
        ->assertSessionHasErrors(['name' => 'Cannot edit OIDC user']);

    expect($this->headscale->listUsers(id: '2')[0]->name)->toBe('bob');
});

test('deleting a user requires password confirmation', function () {
    $this->actingAs($this->admin)
        ->delete(route('users.destroy', '4'), ['confirmation' => 'guest'])
        ->assertRedirect(route('password.confirm'));

    expect($this->headscale->listUsers(id: '4'))->toHaveCount(1);
});

test('deleting a user needs their exact name typed', function () {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('users.destroy', '4'), ['confirmation' => 'nope'])
        ->assertSessionHasErrors(['confirmation' => 'Type guest to confirm.']);

    expect($this->headscale->listUsers(id: '4'))->toHaveCount(1);
});

test('a user with no devices can be deleted', function () {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('users.destroy', '4'), ['confirmation' => 'guest'])
        ->assertRedirect(route('users.index'));

    expect($this->headscale->listUsers(id: '4'))->toBe([]);
});

test('a user who still has devices cannot be deleted, and the reason is shown', function () {
    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('users.destroy', '1'), ['confirmation' => 'alice'])
        ->assertSessionHasErrors(['confirmation' => 'User not empty: node(s) found']);

    expect($this->headscale->listUsers(id: '1'))->toHaveCount(1);
});

test('internal errors keep headscale\'s wording', function () {
    $exception = new HeadscaleException('creating user: name taken', GrpcStatus::Internal);

    expect($exception->userMessage())->toBe('Creating user: name taken');
});
