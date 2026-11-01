<?php

namespace App\Services\Headscale;

use App\Data\Headscale\PolicySnapshotData;
use App\Enums\PolicyStatus;
use App\Exceptions\HeadscaleException;

class PolicyState
{
    private const string NOT_SET_MESSAGE = 'acl policy not found';

    private const string FILE_MISSING_MESSAGE = 'reading policy from path';

    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * Read the policy and work out where headscale keeps it.
     *
     * A server with no policy reports that as an error, which is a normal state
     * here. Only database mode has an update time, so a policy without one
     * comes from a file and can't be written through the API.
     */
    public function load(): PolicySnapshotData
    {
        try {
            $policy = $this->headscale->getPolicy();
        } catch (HeadscaleException $exception) {
            return new PolicySnapshotData(match (true) {
                str_contains($exception->getMessage(), self::NOT_SET_MESSAGE) => PolicyStatus::NotSet,
                str_contains($exception->getMessage(), self::FILE_MISSING_MESSAGE) => PolicyStatus::FileMissing,
                default => throw $exception,
            });
        }

        if ($policy->updatedAt === null) {
            return new PolicySnapshotData(PolicyStatus::FileBacked, $policy->policy);
        }

        if (trim($policy->policy) === '') {
            return new PolicySnapshotData(PolicyStatus::NotSet, updatedAt: $policy->updatedAt);
        }

        return new PolicySnapshotData(PolicyStatus::Stored, $policy->policy, $policy->updatedAt);
    }
}
