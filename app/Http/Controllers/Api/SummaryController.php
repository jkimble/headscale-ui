<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\HeadscaleException;
use App\Http\Controllers\Controller;
use App\Services\Headscale\TailnetOverview;
use Illuminate\Http\JsonResponse;

class SummaryController extends Controller
{
    /**
     * Report the tailnet's counts for a gethomepage widget.
     */
    public function __invoke(TailnetOverview $overview): JsonResponse
    {
        try {
            return response()->json($overview->load()->counts->toArray());
        } catch (HeadscaleException) {
            return response()->json(['error' => 'Headscale is unavailable.'], 503);
        }
    }
}
