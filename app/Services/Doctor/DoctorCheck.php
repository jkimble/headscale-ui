<?php

namespace App\Services\Doctor;

use App\Enums\DoctorStatus;

/**
 * One line of the doctor's report. The message is written for whoever is
 * reading the terminal, so it says what to do rather than only what is wrong.
 *
 * Nothing here may hold a secret: the report is meant to be pasted into an
 * issue or a chat, so only the API key's public prefix is ever named.
 */
final readonly class DoctorCheck
{
    private function __construct(
        public string $group,
        public string $label,
        public DoctorStatus $status,
        public string $message,
    ) {}

    public static function ok(string $group, string $label, string $message): self
    {
        return new self($group, $label, DoctorStatus::Ok, $message);
    }

    public static function warn(string $group, string $label, string $message): self
    {
        return new self($group, $label, DoctorStatus::Warn, $message);
    }

    public static function fail(string $group, string $label, string $message): self
    {
        return new self($group, $label, DoctorStatus::Fail, $message);
    }
}
