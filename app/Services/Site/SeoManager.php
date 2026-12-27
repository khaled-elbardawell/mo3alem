<?php

namespace App\Services\Site;

use App\Enums\Site\SeoPage;
use App\Models\SeoSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SeoManager
{
    public function forPage(SeoPage $page): SeoSetting
    {
        $values = Cache::remember($this->cacheKey($page), 300, function () use ($page): array {
            $setting = SeoSetting::query()
                ->where('page_key', $page->value)
                ->first();

            return $setting?->getAttributes() ?? $page->defaults();
        });

        $setting = (new SeoSetting)->forceFill($values);

        if (blank($setting->description)) {
            $setting->description = $page->defaults()['description'];
        }

        return $setting;
    }

    public function indexingAllowed(): bool
    {
        return app()->isProduction();
    }

    public function robots(Request $request, ?SeoSetting $setting = null): string
    {
        if (! $this->indexingAllowed() || $request->hasAny(['competition', 'qr', 'certificate', 'board', 'short_link'])) {
            return 'noindex,nofollow';
        }

        $page = collect(SeoPage::cases())->first(fn (SeoPage $page): bool => $request->routeIs($page->routeName()));

        if (! $page) {
            return 'noindex,nofollow';
        }

        $setting ??= $this->forPage($page);

        return ($setting->allow_indexing ? 'index' : 'noindex').','.($setting->allow_following ? 'follow' : 'nofollow');
    }

    public function canonicalUrl(SeoPage $page, ?SeoSetting $setting = null): string
    {
        return ($setting ?? $this->forPage($page))->canonical_url ?: $this->routeUrl($page->routeName());
    }

    public function routeUrl(string $name): string
    {
        return rtrim(config('app.url'), '/').route($name, absolute: false);
    }

    public function forget(SeoPage $page): void
    {
        Cache::forget($this->cacheKey($page));
    }

    private function cacheKey(SeoPage $page): string
    {
        return "seo:page:{$page->value}";
    }
}
