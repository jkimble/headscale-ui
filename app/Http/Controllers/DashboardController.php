<?php

namespace App\Http\Controllers;

use App\Services\Headscale\HeadscaleClient;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard, loading the nodes after the shell has painted.
     */
    public function __invoke(HeadscaleClient $headscale): Response
    {
        return Inertia::render('dashboard', [
            'nodes' => Inertia::defer(fn (): array => $headscale->listNodes(), rescue: true),
        ]);
    }
}
