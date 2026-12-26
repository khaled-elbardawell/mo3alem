<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompetitionResource;
use App\Http\Resources\SavedWheelResource;
use App\Models\Competition;
use App\Models\SavedWheel;
use App\SeoPage;
use App\Services\MetricService;
use App\Services\SeoManager;
use App\Services\VisitorIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class WheelController extends Controller
{
    public function __invoke(
        Request $request,
        MetricService $metrics,
        SeoManager $seoManager,
        VisitorIdentity $visitors,
    ): View {
        $visitorIdentifier = $visitors->for($request);
        defer(function () use ($metrics, $visitorIdentifier): void {
            $metrics->recordSiteVisit($visitorIdentifier);
        });

        $loadedCompetition = null;
        $loadedWheel = null;

        if ($request->filled('competition') && $request->user()) {
            $loadedCompetition = Competition::query()
                ->with(['activeParticipants', 'resultEntries'])
                ->findOrFail($request->integer('competition'));
            Gate::authorize('view', $loadedCompetition);
            $loadedCompetition->forceFill(['last_opened_at' => now()])->save();
        } elseif ($request->filled('wheel') && $request->user()) {
            $loadedWheel = SavedWheel::query()
                ->with('nameEntries')
                ->findOrFail($request->integer('wheel'));
            Gate::authorize('view', $loadedWheel);
            $loadedWheel->forceFill(['last_opened_at' => now()])->save();
        }

        $seo = $seoManager->forPage(SeoPage::Wheel);
        $wheelConfig = [
            'authenticated' => (bool) $request->user(),
            'verified' => $request->user()?->hasVerifiedEmail() ?? false,
            'limits' => [
                'savedWheels' => (int) config('resource_limits.saved_wheels', 5),
                'namesPerSavedWheel' => (int) config('resource_limits.names_per_saved_wheel', 2000),
            ],
            'usage' => [
                'savedWheels' => $request->user()?->savedWheels()->count() ?? 0,
            ],
            'competition' => $loadedCompetition
                ? CompetitionResource::make($loadedCompetition)->resolve($request)
                : null,
            'savedWheel' => $loadedWheel
                ? SavedWheelResource::make($loadedWheel)->resolve($request)
                : null,
            'copyMode' => $request->boolean('copy'),
            'routes' => [
                'login' => route('tools.wheel.auth', ['action' => 'login']),
                'register' => route('tools.wheel.auth', ['action' => 'register']),
                'dashboard' => $request->user() ? route('dashboard') : null,
                'index' => $request->user() ? route('saved-wheels.index') : null,
                'store' => $request->user() ? route('saved-wheels.store') : null,
                'showBase' => $request->user() ? url('/saved-wheels') : null,
                'updateBase' => $request->user() ? url('/saved-wheels') : null,
                'competitions' => [
                    'index' => $request->user() ? route('competitions.index') : null,
                    'store' => $request->user() ? route('competitions.store') : null,
                    'showBase' => $request->user() ? url('/competitions') : null,
                    'updateBase' => $request->user() ? url('/competitions') : null,
                ],
                'metrics' => route('activity-metrics.store'),
            ],
            'csrfToken' => csrf_token(),
        ];

        return view('public.tools.wheel', compact('seo', 'wheelConfig'));
    }
}
