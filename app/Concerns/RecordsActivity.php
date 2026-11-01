<?php

namespace App\Concerns;

use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Exceptions\HeadscaleException;
use App\Services\ActivityLog;
use Closure;

trait RecordsActivity
{
    /**
     * Run a change to headscale and log its outcome, including a refusal.
     *
     * Pass a closure as the summary when it depends on the result.
     *
     * @template TResult
     *
     * @param  string|(Closure(TResult): string)|null  $summary
     * @param  Closure(): TResult  $operation
     * @return TResult
     */
    private function recording(ActivityAction $action, ?string $targetId, string|Closure|null $summary, Closure $operation): mixed
    {
        $log = app(ActivityLog::class);

        try {
            $result = $operation();
        } catch (HeadscaleException $exception) {
            $log->record(
                $action,
                $targetId,
                $summary instanceof Closure ? null : $summary,
                ActivityResult::Failed,
                $exception->userMessage(),
            );

            throw $exception;
        }

        $log->record($action, $targetId, $summary instanceof Closure ? $summary($result) : $summary);

        return $result;
    }
}
