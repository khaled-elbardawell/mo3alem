<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Models\TypingLesson;
use App\Services\Site\SeoManager;
use Illuminate\View\View;

class TypingTrainerController extends Controller
{
    public function __invoke(SeoManager $seoManager): View
    {
        $seo = $seoManager->forPage(SeoPage::TypingTrainer);
        $typingLessons = TypingLesson::query()
            ->select(['id', 'public_key', 'language', 'title', 'subtitle', 'level', 'goal_wpm', 'sort_order'])
            ->active()
            ->whereHas('passages', fn ($query) => $query->active())
            ->with(['passages' => fn ($query) => $query
                ->select(['id', 'typing_lesson_id', 'public_key', 'title', 'content', 'sort_order', 'content_version'])
                ->active()
                ->ordered()])
            ->ordered()
            ->get()
            ->groupBy('language')
            ->map(fn ($lessons) => $lessons->map->toToolConfig()->values()->all());

        $typingLessons = [
            'ar' => $typingLessons->get('ar', []),
            'en' => $typingLessons->get('en', []),
        ];

        return view('site.tools.typing-trainer', compact('seo', 'typingLessons'));
    }
}
