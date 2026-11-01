<?php

namespace App\Http\Controllers;

use App\Concerns\RecordsActivity;
use App\Concerns\RespondsToHeadscale;
use App\Data\Headscale\ApiKeyData;
use App\Enums\ActivityAction;
use App\Enums\KeyExpiryPreset;
use App\Http\Requests\ApiKeys\StoreApiKeyRequest;
use App\Services\Headscale\ConfiguredApiKey;
use App\Services\Headscale\HeadscaleClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ApiKeyController extends Controller
{
    use RecordsActivity, RespondsToHeadscale;

    public function __construct(
        private readonly HeadscaleClient $headscale,
        private readonly ConfiguredApiKey $configuredKey,
    ) {}

    /**
     * Show the API keys table.
     */
    public function index(): Response
    {
        return Inertia::render('api-keys/index', [
            'apiKeys' => Inertia::defer(fn (): array => $this->headscale->listApiKeys(), rescue: true),
            'inUsePrefix' => $this->configuredKey->displayPrefix(),
        ]);
    }

    /**
     * Create a key and flash its secret, which exists only in this response.
     */
    public function store(StoreApiKeyRequest $request): RedirectResponse
    {
        $expiration = $request->enum('expiry', KeyExpiryPreset::class)?->expiresAt($request->date('customExpiry'));

        $created = null;

        $this->reportingFailureOn('expiry', function () use ($expiration, &$created): void {
            $created = $this->recording(
                ActivityAction::ApiKeyCreated,
                null,
                "Expires {$expiration?->toDateString()}",
                fn () => $this->headscale->createApiKey($expiration),
            );
        });

        Inertia::flash('createdApiKey', $created->apiKey);

        return back();
    }

    /**
     * Expire a key so that it can no longer be used.
     */
    public function expire(string $apiKey): RedirectResponse
    {
        $key = $this->replaceableKey($apiKey);

        $this->recording(ActivityAction::ApiKeyExpired, $key->id, $key->prefix, fn () => $this->headscale->expireApiKey(id: $key->id));

        return $this->backWithSuccess('Key expired.');
    }

    /**
     * Delete a key.
     */
    public function destroy(string $apiKey): RedirectResponse
    {
        $key = $this->replaceableKey($apiKey);

        $this->recording(ActivityAction::ApiKeyDeleted, $key->id, $key->prefix, fn () => $this->headscale->deleteApiKey($key->prefix));

        return $this->backWithSuccess('Key deleted.');
    }

    /**
     * Find a key, refusing the one this app runs on: losing it would lock the
     * app out of headscale, with no way to fix that from here.
     */
    private function replaceableKey(string $id): ApiKeyData
    {
        $key = array_find($this->headscale->listApiKeys(), fn (ApiKeyData $key): bool => $key->id === $id);

        abort_if($key === null, 404);

        if ($this->configuredKey->matches($key)) {
            throw ValidationException::withMessages([
                'apiKey' => 'This app is using that key. Create a new one and update HEADSCALE_API_KEY first.',
            ]);
        }

        return $key;
    }
}
