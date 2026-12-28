<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Http\Resources\Teacher\CompetitionResource;
use App\Models\Competition;
use App\Services\Site\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WheelController extends Controller
{
    public function __invoke(
        Request $request,
        SeoManager $seoManager,
    ): View {
        $loadedCompetition = null;

        if ($request->filled('competition') && $request->user()) {
            $loadedCompetition = Competition::query()
                ->with(['activeParticipants', 'resultEntries'])
                ->findOrFail($request->integer('competition'));
            Gate::authorize('view', $loadedCompetition);
            $loadedCompetition->forceFill(['last_opened_at' => now()])->save();
        }

        $seo = $seoManager->forPage(SeoPage::Wheel);
        $wheelConfig = [
            'authenticated' => (bool) $request->user(),
            'verified' => $request->user()?->hasVerifiedEmail() ?? false,
            'canSave' => Gate::allows('create', Competition::class),
            'limits' => ['namesPerCompetition' => 2000],
            'competition' => $loadedCompetition
                ? CompetitionResource::make($loadedCompetition)->resolve($request)
                : null,
            'routes' => [
                'login' => route('tools.wheel.auth', ['action' => 'login']),
                'register' => route('tools.wheel.auth', ['action' => 'register']),
                'dashboard' => $request->user() ? route('dashboard') : null,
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

        return view('site.tools.wheel', compact('seo', 'wheelConfig'));
    }
}
