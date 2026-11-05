<?php

namespace App\Enums;

enum DoctorStatus: string
{
    case Ok = 'ok';
    case Warn = 'warn';
    case Fail = 'fail';

    /**
     * Only a failure means the app can't do its job. A warning is something to
     * look at, so it must not stop a scripted run.
     */
    public function isFailure(): bool
    {
        return $this === self::Fail;
    }
}
