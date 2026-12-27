<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Site\ActivityMetricRequest;
use App\Services\General\MetricService;
use Illuminate\Http\Response;

class ActivityMetricController extends Controller
{
    public function __invoke(ActivityMetricRequest $request, MetricService $metrics): Response
    {
        $metric = match ($request->validated('event')) {
            'spin' => 'spins',
            'import' => 'imports',
            'qr_generate' => 'qr_generated',
            'certificate_generate' => 'certificate_generated',
        };

        $metrics->increment($metric);

        if ($request->user()) {
            $metrics->recordActiveUser($request->user());
        }

        return response()->noContent();
    }
}
