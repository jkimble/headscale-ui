<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Enums\ActivityAction;
use App\Http\Requests\Users\DestroyUserRequest;
use App\Http\Requests\Users\RenameUserRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\UserDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(
        private readonly HeadscaleClient $headscale,
        private readonly UserDirectory $directory,
    ) {}

    /**
     * Show the users table.
     */
    public function index(): Response
    {
        return Inertia::render('users/index', [
            'users' => Inertia::defer(fn (): array => $this->directory->summaries(), rescue: true),
        ]);
    }

    /**
     * Show one user with their devices and pre-auth keys.
     */
    public function show(string $user): Response
    {
        return Inertia::render('users/show', [
            'user' => $this->directory->find($user),
            'devices' => fn (): array => $this->directory->devicesOf($user),
            'preAuthKeys' => fn (): array => $this->directory->preAuthKeysOf($user),
        ]);
    }

    /**
     * Create a user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $name = $request->string('name')->toString();

        $this->reportingFailureOn('name', fn () => $this->recording(
            ActivityAction::UserCreated,
            null,
            $name,
            fn () => $this->headscale->createUser(
                $name,
                $request->string('displayName')->toString(),
                $request->string('email')->toString(),
                $request->string('pictureUrl')->toString(),
            ),
        ));

        return $this->backWithSuccess('User created.');
    }

    /**
     * Rename a user.
     */
    public function rename(RenameUserRequest $request, string $user): RedirectResponse
    {
        $name = $request->string('name')->toString();

        $this->reportingFailureOn('name', fn () => $this->recording(
            ActivityAction::UserRenamed,
            $user,
            "Renamed to {$name}",
            fn () => $this->headscale->renameUser($user, $name),
        ));

        return $this->backWithSuccess('User renamed.');
    }

    /**
     * Delete a user after checking the typed confirmation.
     */
    public function destroy(DestroyUserRequest $request, string $user): RedirectResponse
    {
        $target = $this->directory->find($user);

        if ($request->string('confirmation')->toString() !== $target->name) {
            throw ValidationException::withMessages(['confirmation' => "Type {$target->name} to confirm."]);
        }

        $this->reportingFailureOn('confirmation', fn () => $this->recording(
            ActivityAction::UserDeleted,
            $user,
            $target->name,
            fn () => $this->headscale->deleteUser($user),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$target->name} deleted."]);

        return to_route('users.index');
    }
}
