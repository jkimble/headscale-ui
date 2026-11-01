<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Enums\ActivityAction;
use App\Enums\KeyExpiryPreset;
use App\Http\Requests\PreAuthKeys\StorePreAuthKeyRequest;
use App\Services\Headscale\DeclaredTags;
use App\Services\Headscale\Enrollment;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PreAuthKeyController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * Show the pre-auth keys table.
     */
    public function index(DeclaredTags $declaredTags): Response
    {
        return Inertia::render('pre-auth-keys/index', [
            'preAuthKeys' => Inertia::defer(fn (): array => $this->headscale->listPreAuthKeys(), rescue: true),
            'users' => Inertia::defer(fn (): array => $this->headscale->listUsers(), group: 'form', rescue: true),
            'tagCatalog' => Inertia::defer(fn () => $declaredTags->load(), group: 'form'),
        ]);
    }

    /**
     * Create a key and flash its enrollment details, which hold the secret and
     * exist only in this response.
     */
    public function store(StorePreAuthKeyRequest $request, Enrollment $enrollment): RedirectResponse
    {
        /** @var list<string> $aclTags */
        $aclTags = $request->array('aclTags');

        $expiration = $request->enum('expiry', KeyExpiryPreset::class)?->expiresAt($request->date('customExpiry'));

        $key = null;

        $this->reportingFailureOn('userId', function () use ($request, $aclTags, $expiration, &$key): void {
            $key = $this->recording(
                ActivityAction::PreAuthKeyCreated,
                null,
                "Expires {$expiration?->toDateString()}",
                fn () => $this->headscale->createPreAuthKey(
                    $request->filled('userId') ? $request->string('userId')->toString() : null,
                    $request->boolean('reusable'),
                    $request->boolean('ephemeral'),
                    $expiration,
                    $aclTags,
                ),
            );
        });

        Inertia::flash('enrollment', $enrollment->forKey($key->key)->toArray());

        return back();
    }

    /**
     * Expire a key so that it can no longer register devices.
     */
    public function expire(string $preAuthKey): RedirectResponse
    {
        $this->recording(ActivityAction::PreAuthKeyExpired, $preAuthKey, null, fn () => $this->headscale->expirePreAuthKey($preAuthKey));

        return $this->backWithSuccess('Key expired.');
    }

    /**
     * Delete a key.
     */
    public function destroy(string $preAuthKey): RedirectResponse
    {
        $this->recording(ActivityAction::PreAuthKeyDeleted, $preAuthKey, null, fn () => $this->headscale->deletePreAuthKey($preAuthKey));

        return $this->backWithSuccess('Key deleted.');
    }
}
