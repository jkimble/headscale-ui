<?php

namespace App\Services\Headscale;

use App\Data\Headscale\HeadscaleStatusData;
use App\Enums\HeadscaleHealthState;
use App\Exceptions\HeadscaleException;

class HeadscaleStatusChecker
{
    public function __construct(private readonly HeadscaleClient $headscale) {}

    /**
     * Report the server's state, treating failure as a state rather than an error.
     */
    public function check(): HeadscaleStatusData
    {
        try {
            $health = $this->headscale->health();
        } catch (HeadscaleException $exception) {
            return new HeadscaleStatusData(HeadscaleHealthState::Unreachable, $exception->userMessage());
        }

        return $health->databaseConnectivity
            ? new HeadscaleStatusData(HeadscaleHealthState::Healthy, 'Headscale is responding and can reach its database.')
            : new HeadscaleStatusData(HeadscaleHealthState::Degraded, 'Headscale is responding but cannot reach its database.');
    }
}
