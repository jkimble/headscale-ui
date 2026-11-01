<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Enums\ActivityAction;
use App\Http\Requests\Registration\AuthRequest;
use App\Http\Requests\Registration\RegisterDeviceRequest;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RegisterDeviceController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * Show the forms. Headscale can't list waiting devices, so the auth ID has
     * to be pasted in.
     */
    public function index(): Response
    {
        return Inertia::render('register-device/index', [
            'users' => Inertia::defer(fn (): array => $this->headscale->listUsers(), rescue: true),
        ]);
    }

    /**
     * Give a waiting device to a user, which finishes its registration.
     */
    public function register(RegisterDeviceRequest $request): RedirectResponse
    {
        $user = $request->string('user')->toString();

        $this->reportingFailureOn('authId', fn () => $this->recording(
            ActivityAction::DeviceRegistered,
            null,
            "Registered to {$user}",
            fn () => $this->headscale->authRegister($user, $request->string('authId')->toString()),
        ));

        return $this->backWithSuccess('Device registered.');
    }

    /**
     * Approve a waiting auth request.
     */
    public function approve(AuthRequest $request): RedirectResponse
    {
        $this->reportingFailureOn('authId', fn () => $this->recording(
            ActivityAction::AuthApproved,
            null,
            null,
            fn () => $this->headscale->authApprove($request->string('authId')->toString()),
        ));

        return $this->backWithSuccess('Request approved.');
    }

    /**
     * Reject a waiting auth request.
     */
    public function reject(AuthRequest $request): RedirectResponse
    {
        $this->reportingFailureOn('authId', fn () => $this->recording(
            ActivityAction::AuthRejected,
            null,
            null,
            fn () => $this->headscale->authReject($request->string('authId')->toString()),
        ));

        return $this->backWithSuccess('Request rejected.');
    }
}
