<?php

namespace App\Http\Controllers;

use App\Services\ActivityLog;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    /**
     * Show what has been done through this app, newest first.
     */
    public function __invoke(ActivityLog $activity): Response
    {
        return Inertia::render('activity/index', [
            'activity' => $activity->paginate(),
        ]);
    }
}
