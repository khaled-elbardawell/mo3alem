<?php

namespace App\Services\Teacher;

use App\Models\TypingChallenge;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DashboardService
{
    public function sectionFor(User $user, string $requestedSection): string
    {
        return in_array($requestedSection, ['competitions', 'links', 'qr', 'certificates', 'boards'], true)
            ? $requestedSection
            : ($user->canUseTeacherWorkspace() ? 'overview' : 'competitions');
    }

    /** @return LengthAwarePaginator<int, Model> */
    public function resources(User $user, string $section, string $search, string $sort): LengthAwarePaginator
    {
        $order = match (true) {
            $sort === 'title' => ['title', 'asc'],
            $sort === 'names' && $section === 'competitions' => ['names_count', 'desc'],
            $sort === 'results' && $section === 'competitions' => ['results_count', 'desc'],
            $sort === 'visits' && $section === 'links' => ['visit_count', 'desc'],
            $sort === 'oldest' => ['updated_at', 'asc'],
            default => ['updated_at', 'desc'],
        };

        $query = match ($section) {
            'qr' => $user->qrCodes(),
            'links' => $user->shortLinks(),
            'certificates' => $user->certificates(),
            'boards' => $user->smartBoards(),
            default => $user->competitions(),
        };

        return $query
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
            ->paginate(config('teacher.dashboard.per_page'))
            ->withQueryString();
    }

    /**
     * @return array{
     *     recentClassrooms: EloquentCollection,
     *     recentWorks: Collection<int, array{section: string, item: Model}>,
     *     resourceCounts: array<string, int>,
     *     summary: array{classrooms: int, students: int, works: int}
     * }
     */
    public function overview(User $user): array
    {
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
        $recentLimit = config('teacher.dashboard.recent_works');

        foreach ($queries as $resourceSection => $query) {
            $resourceCounts[$resourceSection] = $query->count();
            $recentWorks = $recentWorks->concat(
                $query->latest('updated_at')->orderByDesc('id')->limit($recentLimit)->get(['id', 'title', 'updated_at'])
                    ->map(fn (Model $item): array => ['section' => $resourceSection, 'item' => $item])
            );
        }

        $recentWorks = $recentWorks->sortByDesc('item.updated_at')->take($recentLimit)->values();
        $summary = [
            'classrooms' => $user->classrooms()->count(),
            'students' => $user->students()->count(),
            'works' => array_sum($resourceCounts),
        ];
        $recentClassrooms = $user->classrooms()->withCount('students')->latest('updated_at')
            ->limit(config('teacher.dashboard.recent_classrooms'))->get();

        return compact('recentClassrooms', 'recentWorks', 'resourceCounts', 'summary');
    }
}
