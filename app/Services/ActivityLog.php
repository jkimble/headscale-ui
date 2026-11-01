<?php

namespace App\Services;

use App\Data\ActivityData;
use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Models\Activity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Records what was done through this app. Headscale has no audit log of its
 * own, so changes made with its CLI or by OIDC logins never appear here.
 *
 * Summaries are shown to the operator and kept indefinitely, so they must never
 * hold a key, a secret or a policy body.
 */
class ActivityLog
{
    private const int PER_PAGE = 50;

    private const int MAX_TEXT_LENGTH = 255;

    public function record(
        ActivityAction $action,
        ?string $targetId = null,
        ?string $summary = null,
        ActivityResult $result = ActivityResult::Succeeded,
        ?string $message = null,
        ?string $actor = null,
    ): void {
        Activity::query()->create([
            'actor' => $actor ?? auth()->user()->name ?? 'Unknown',
            'action' => $action,
            'target_type' => $action->targetType(),
            'target_id' => $targetId,
            'summary' => $summary === null ? null : Str::limit($summary, self::MAX_TEXT_LENGTH - 3),
            'result' => $result,
            'message' => $message === null ? null : Str::limit($message, self::MAX_TEXT_LENGTH - 3),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, ActivityData>
     */
    public function paginate(): LengthAwarePaginator
    {
        return Activity::query()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->through(fn (Activity $activity): ActivityData => ActivityData::fromModel($activity));
    }
}
