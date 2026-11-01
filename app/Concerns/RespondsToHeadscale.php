<?php

namespace App\Concerns;

use App\Exceptions\HeadscaleException;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

trait RespondsToHeadscale
{
    /**
     * Show a headscale refusal beside the field it concerns.
     *
     * @param  Closure(): mixed  $mutation
     */
    private function reportingFailureOn(string $field, Closure $mutation): void
    {
        try {
            $mutation();
        } catch (HeadscaleException $exception) {
            throw ValidationException::withMessages([$field => $exception->userMessage()]);
        }
    }

    private function backWithSuccess(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
