<?php

use App\Enums\General\UserRole;
use App\Enums\Site\SeoPage;
use App\Models\SeoSetting;
use App\Models\SmartBoardSession;
use App\Models\TypingChallenge;
use App\Models\User;
use App\Services\Site\SeoManager;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    SeoSetting::query()->count();
});

test('all public pages have complete unique search and social metadata in production', function () {
    $this->app->instance('env', 'production');
    config(['app.url' => 'https://school.example']);
    $titles = [];
    $descriptions = [];

    foreach (SeoPage::cases() as $page) {
        $response = $this->get(route($page->routeName(), absolute: false).'?utm_source=audit')
            ->assertSuccessful()
            ->assertHeader('X-Robots-Tag', 'index,follow');

        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new DOMXPath($document);
        $canonical = 'https://school.example'.route($page->routeName(), absolute: false);

        expect($xpath->query('//title'))->toHaveCount(1)
            ->and($xpath->query('//h1'))->toHaveCount(1)
            ->and($xpath->query('//meta[@name="description"]'))->toHaveCount(1)
            ->and($xpath->query('//meta[@name="robots"]'))->toHaveCount(1)
            ->and($xpath->evaluate('string(//meta[@name="robots"]/@content)'))->toBe('index,follow')
            ->and($xpath->query('//link[@rel="canonical"]'))->toHaveCount(1)
            ->and($xpath->evaluate('string(//link[@rel="canonical"]/@href)'))->toBe($canonical)
            ->and($xpath->evaluate('string(//meta[@property="og:url"]/@content)'))->toBe($canonical)
            ->and($xpath->evaluate('string(//html/@lang)'))->toBe('ar');

        foreach (['og:title', 'og:description', 'og:image', 'og:locale', 'og:site_name'] as $property) {
            expect($xpath->evaluate('string(//meta[@property="'.$property.'"]/@content)'))->not->toBeEmpty();
        }

        foreach (['twitter:card', 'twitter:title', 'twitter:description', 'twitter:image'] as $name) {
            expect($xpath->evaluate('string(//meta[@name="'.$name.'"]/@content)'))->not->toBeEmpty();
        }

        $titles[] = trim($xpath->evaluate('string(//title)'));
        $descriptions[] = $xpath->evaluate('string(//meta[@name="description"]/@content)');
    }

    expect(array_unique($titles))->toHaveCount(count(SeoPage::cases()))
        ->and(array_unique($descriptions))->toHaveCount(count(SeoPage::cases()));
});

test('non production environments override public page indexing settings', function (string $environment, SeoPage $page) {
    $setting = SeoSetting::query()->updateOrCreate(['page_key' => $page->value], $page->defaults());
    app(SeoManager::class)->forget($page);
    $this->app->instance('env', $environment);

    $this->get(route($page->routeName()))
        ->assertSuccessful()
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow')
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
        ->assertDontSee('content="index,follow"', false);

    expect($setting->fresh()->allow_indexing)->toBeTrue();
})->with(['local', 'testing', 'staging', 'preview'])->with(SeoPage::cases());

test('non production environments publish no sitemap links but allow crawlers to read noindex', function (string $environment) {
    $this->app->instance('env', $environment);

    $this->get(route('robots'))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow')
        ->assertSee('Allow: /')
        ->assertDontSee('Disallow: /')
        ->assertDontSee('Sitemap:');

    $this->get(route('sitemap'))->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
    expect(file_exists(public_path('robots.txt')))->toBeFalse();
})->with(['local', 'testing', 'staging', 'preview']);

test('production sitemap contains exactly the eligible public pages and stable canonical urls', function () {
    $this->app->instance('env', 'production');
    config(['app.url' => 'https://school.example']);
    SeoSetting::query()->delete();

    foreach (SeoPage::cases() as $page) {
        app(SeoManager::class)->forget($page);
    }

    $xml = $this->get(route('sitemap'))->assertSuccessful()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertDontSee('<lastmod>', false)->getContent();
    $sitemap = simplexml_load_string($xml);

    expect($sitemap)->not->toBeFalse()
        ->and($sitemap->url)->toHaveCount(count(SeoPage::cases()));

    foreach (SeoPage::cases() as $page) {
        expect($xml)->toContain('<loc>https://school.example'.route($page->routeName(), absolute: false).'</loc>');
    }

    $this->get(route('robots'))->assertSuccessful()->assertSee('Sitemap: https://school.example/sitemap.xml');
});

test('sitemap respects page exclusions custom canonicals and xml escaping', function () {
    $this->app->instance('env', 'production');
    SeoSetting::query()->updateOrCreate(['page_key' => 'qr'], ['allow_indexing' => false]);
    SeoSetting::query()->updateOrCreate(['page_key' => 'wheel'], ['include_in_sitemap' => false]);
    $canonical = 'https://school.example/custom?type=lesson&name=teacher\'s';
    SeoSetting::query()->updateOrCreate(['page_key' => 'certificates'], ['canonical_url' => $canonical]);

    $xml = $this->get(route('sitemap'))->assertSuccessful()->getContent();
    $sitemap = simplexml_load_string($xml);
    $locations = array_map(fn ($url): string => (string) $url->loc, iterator_to_array($sitemap->url, false));

    expect($locations)->toHaveCount(count(SeoPage::cases()) - 2)
        ->not->toContain(route('tools.qr'), route('tools.wheel'))
        ->toContain($canonical);
});

test('public account and participation pages are never indexed in production', function (string $routeName) {
    $this->app->instance('env', 'production');

    $this->get(route($routeName))->assertSuccessful()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
})->with(['login', 'register', 'typing.join']);

test('protected pages and their authentication redirects are never indexed', function (string $routeName) {
    $this->app->instance('env', 'production');
    $this->get(route($routeName))->assertRedirect()->assertHeader('X-Robots-Tag', 'noindex,nofollow');

    $user = User::factory()->create(['role' => $routeName === 'admin.dashboard' ? UserRole::Admin : UserRole::Teacher]);
    $this->actingAs($user)->get(route($routeName))->assertSuccessful()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
})->with(['dashboard', 'profile.edit', 'teacher.classrooms.index', 'admin.dashboard']);

test('shared classroom content and session json are never indexed', function () {
    $session = SmartBoardSession::factory()->create();
    $challenge = TypingChallenge::factory()->create();
    $this->app->instance('env', 'production');

    $this->get(route('smart-board.join', $session))->assertSuccessful()
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow')
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    $this->get(route('typing.play.show', $challenge))->assertSuccessful()
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow')
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    $this->getJson(route('smart-board-sessions.show', $session))->assertSuccessful()
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow');
});

test('saved resource query parameters disable indexing without changing the canonical', function (string $routeName, string $parameter) {
    $this->app->instance('env', 'production');

    $this->get(route($routeName, [$parameter => '']))->assertSuccessful()
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow')
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
        ->assertSee('<link rel="canonical" href="'.app(SeoManager::class)->routeUrl($routeName).'">', false);
})->with([
    ['tools.wheel', 'competition'], ['tools.qr', 'qr'], ['tools.certificates', 'certificate'],
    ['tools.smart-board', 'board'], ['tools.short-url', 'short_link'],
]);

test('error health and api responses are not indexable in any environment', function (string $environment) {
    $this->app->instance('env', $environment);
    Route::get('/seo-unavailable', fn () => abort(503));

    $this->get('/missing-seo-page')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
    $this->get('/seo-unavailable')->assertStatus(503)->assertHeader('X-Robots-Tag', 'noindex,nofollow');
    $this->get('/up')->assertSuccessful()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
    $this->getJson('/api/missing')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
})->with(['local', 'production']);

test('empty configured descriptions fall back to the page description', function () {
    SeoSetting::query()->updateOrCreate(['page_key' => 'home'], ['description' => null]);

    $this->get(route('home'))->assertSuccessful()
        ->assertSee('<meta name="description" content="'.SeoPage::Home->defaults()['description'].'">', false);
});

test('non production indexing protection overrides an existing permissive response header', function () {
    $this->app->instance('env', 'staging');
    Route::get('/seo-permissive-header', fn () => response('Preview')->header('X-Robots-Tag', 'index,follow'));

    $this->get('/seo-permissive-header')->assertSuccessful()->assertHeader('X-Robots-Tag', 'noindex,nofollow');
});
