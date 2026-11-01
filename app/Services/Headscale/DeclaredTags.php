<?php

namespace App\Services\Headscale;

use App\Data\Headscale\TagCatalogData;
use App\Exceptions\HeadscaleException;
use JsonException;

class DeclaredTags
{
    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * List the tags the policy's tagOwners declares, which are the only ones
     * headscale accepts. A server with no readable policy declares none.
     */
    public function load(): TagCatalogData
    {
        try {
            $policy = HuJson::decode($this->headscale->getPolicy()->policy);
        } catch (HeadscaleException|JsonException) {
            return new TagCatalogData(policyReadable: false);
        }

        $tagOwners = $policy['tagOwners'] ?? [];

        return new TagCatalogData(
            policyReadable: true,
            tags: is_array($tagOwners) ? array_map(strval(...), array_keys($tagOwners)) : [],
        );
    }
}
