<?php

namespace App\Http\Controllers;

use App\Data\Headscale\TailnetOverviewData;
use App\Services\Headscale\TailnetOverview;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard, loading the overview after the shell has painted.
     */
    public function __invoke(TailnetOverview $overview): Response
    {
        return Inertia::render('dashboard', [
            'overview' => Inertia::defer(fn (): TailnetOverviewData => $overview->load(), rescue: true),
        ]);
    }
}
