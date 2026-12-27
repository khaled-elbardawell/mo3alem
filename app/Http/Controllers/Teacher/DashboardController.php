<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\General\Controller;
use App\Models\Competition;
use App\Services\Teacher\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', Competition::class);
        $user = $request->user();
        $section = $this->dashboard->sectionFor($user, $request->string('section')->toString());

        if ($section === 'overview') {
            return view('teacher.dashboard', ['section' => $section, ...$this->dashboard->overview($user)]);
        }

        $search = $request->string('search')->trim()->toString();
        $sort = $request->string('sort')->toString();
        $items = $this->dashboard->resources($user, $section, $search, $sort);

        return view('teacher.dashboard', compact('items', 'search', 'section', 'sort'));
    }
}
