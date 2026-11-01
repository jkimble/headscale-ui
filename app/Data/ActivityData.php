<?php

namespace App\Data;

use App\Enums\ActivityResult;
use App\Models\Activity;
use Spatie\LaravelData\Data;

class ActivityData extends Data
{
    public function __construct(
        public int $id,
        public string $actor,
        public string $label,
        public string $targetType,
        public ?string $targetId,
        public ?string $summary,
        public ActivityResult $result,
        public ?string $message,
        public string $createdAt,
    ) {}

    public static function fromModel(Activity $activity): self
    {
        return new self(
            $activity->id,
            $activity->actor,
            $activity->action->label(),
            $activity->target_type,
            $activity->target_id,
            $activity->summary,
            $activity->result,
            $activity->message,
            $activity->created_at->toIso8601String(),
        );
    }
}
