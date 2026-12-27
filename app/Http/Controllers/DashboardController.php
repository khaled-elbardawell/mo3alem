<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\TypingChallenge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $requestedSection = $request->string('section')->toString();
        $section = in_array($requestedSection, ['competitions', 'links', 'qr', 'certificates', 'boards'], true)
            ? $requestedSection
            : ($request->user()->isTeacher() ? 'overview' : 'competitions');
        Gate::authorize('viewAny', Competition::class);

        if ($section === 'overview') {
            return $this->overview($request);
        }

        $search = $request->string('search')->trim()->toString();
        $sort = $request->string('sort')->toString();

        $order = match (true) {
            $sort === 'title' => ['title', 'asc'],
            $sort === 'names' && $section === 'competitions' => ['names_count', 'desc'],
            $sort === 'results' && $section === 'competitions' => ['results_count', 'desc'],
            $sort === 'visits' && $section === 'links' => ['visit_count', 'desc'],
            $sort === 'oldest' => ['updated_at', 'asc'],
            default => ['updated_at', 'desc'],
        };

        $query = match ($section) {
            'qr' => $request->user()->qrCodes(),
            'links' => $request->user()->shortLinks(),
            'certificates' => $request->user()->certificates(),
            'boards' => $request->user()->smartBoards(),
            default => $request->user()->competitions(),
        };

        $items = $query
            ->when($search, function (Builder $query) use ($search, $section): void {
                $query->where(function (Builder $query) use ($search, $section): void {
                    $query->where('title', 'like', '%'.$search.'%');

                    if ($section === 'links') {
                        $query->orWhere('slug', 'like', '%'.$search.'%');
                    }
                });
            })
            ->orderBy(...$order)
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('users.dashboard', compact('items', 'search', 'section', 'sort'));
    }

    private function overview(Request $request): View
    {
        $user = $request->user();
        $queries = [
            'competitions' => $user->competitions(),
            'typing' => TypingChallenge::where('teacher_id', $user->id),
            'certificates' => $user->certificates(),
            'boards' => $user->smartBoards(),
            'links' => $user->shortLinks(),
            'qr' => $user->qrCodes(),
        ];
        $resourceCounts = [];
        $recentWorks = collect();

        foreach ($queries as $resourceSection => $query) {
            $resourceCounts[$resourceSection] = $query->count();
            $recentWorks = $recentWorks->concat(
                $query->latest('updated_at')->orderByDesc('id')->limit(6)->get(['id', 'title', 'updated_at'])
                    ->map(fn (Model $item): array => ['section' => $resourceSection, 'item' => $item])
            );
        }

        $recentWorks = $recentWorks->sortByDesc('item.updated_at')->take(6)->values();
        $summary = [
            'classrooms' => $user->classrooms()->count(),
            'students' => $user->students()->count(),
            'works' => array_sum($resourceCounts),
        ];
        $recentClassrooms = $user->classrooms()->withCount('students')->latest('updated_at')->limit(3)->get();

        return view('users.dashboard', [
            'section' => 'overview',
            ...compact('recentClassrooms', 'recentWorks', 'resourceCounts', 'summary'),
        ]);
    }
}
