<?php

namespace App\Services\Headscale;

use App\Data\Headscale\ApiKeyData;

/**
 * Identifies the API key this app runs on, without exposing it. The prefix is
 * the public part of a key: headscale lists it, and it can't be used to log in.
 */
class ConfiguredApiKey
{
    private const string KEY_PREFIX = 'hskey-api-';

    private const int PREFIX_LENGTH = 12;

    private const int LEGACY_PREFIX_LENGTH = 7;

    /**
     * Get the key's prefix in the masked form headscale lists it in.
     */
    public function displayPrefix(): ?string
    {
        $key = config('headscale.key');

        if (! is_string($key) || $key === '') {
            return null;
        }

        return str_starts_with($key, self::KEY_PREFIX)
            ? substr($key, 0, strlen(self::KEY_PREFIX) + self::PREFIX_LENGTH).'-***'
            : substr($key, 0, self::LEGACY_PREFIX_LENGTH).'***';
    }

    public function matches(ApiKeyData $key): bool
    {
        return $key->prefix === $this->displayPrefix();
    }
}
