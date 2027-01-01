<?php

use App\Enums\General\UserRole;
use App\Enums\Site\AdCampaignStatus;
use App\Enums\Site\AdPlacement;
use App\Models\AdCampaign;
use App\Models\AdDailyStat;
use App\Models\DailyMetric;
use App\Models\SeoSetting;
use App\Models\UniqueMetricEvent;
use App\Models\User;
use App\Services\General\MetricService;
use App\Services\General\VisitorIdentity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

test('daily metrics can be incremented atomically', function () {
    app(MetricService::class)->increment('registrations');

    expect(DailyMetric::query()->where('date', today()->toDateString())->value('registrations'))->toBe(1);
});

test('unique metrics remain deduplicated after the cache is cleared', function () {
    $metrics = app(MetricService::class);
    $campaign = AdCampaign::factory()->create();

    expect($metrics->recordAdImpression($campaign->id, 'same-visitor'))->toBeTrue();
    Cache::flush();
    expect($metrics->recordAdImpression($campaign->id, 'same-visitor'))->toBeFalse();

    expect(DailyMetric::query()->where('date', today()->toDateString())->value('ad_impressions'))->toBe(1)
        ->and(UniqueMetricEvent::query()->count())->toBe(1);
});

test('an eligible campaign is displayed and unique impressions and clicks are counted', function () {
    $this->withCookie(VisitorIdentity::COOKIE_NAME, fake()->uuid());

    $campaign = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'status' => AdCampaignStatus::Active,
        'target_url' => 'https://example.com/offer',
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('href="https://example.com/offer"', false)
        ->assertSee(route('ads.click', $campaign), false)
        ->assertSee(route('ads.impression', $campaign), false)
        ->assertSee(Storage::disk('public')->url($campaign->image_path), false);

    expect(AdDailyStat::query()->whereBelongsTo($campaign, 'campaign')->value('impressions'))->toBeNull();

    $this->post(route('ads.impression', $campaign))->assertNoContent();
    $this->post(route('ads.impression', $campaign))->assertNoContent();

    $this->post(route('ads.click', $campaign))->assertNoContent();
    $this->post(route('ads.click', $campaign))->assertNoContent();

    $stats = AdDailyStat::query()->whereBelongsTo($campaign, 'campaign')->firstOrFail();
    $dailyMetrics = DailyMetric::query()->where('date', today()->toDateString())->firstOrFail();

    expect($stats->impressions)->toBe(1)
        ->and($stats->clicks)->toBe(1)
        ->and($dailyMetrics->ad_impressions)->toBe(1)
        ->and($dailyMetrics->ad_clicks)->toBe(1);
});

test('only campaigns matching placement status and schedule are displayed', function () {
    $eligible = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'status' => AdCampaignStatus::Active,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addMinute(),
    ]);
    $draft = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'status' => AdCampaignStatus::Draft,
    ]);
    $future = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'starts_at' => now()->addMinute(),
        'ends_at' => now()->addHour(),
    ]);
    $expired = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->subMinute(),
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(route('ads.click', $eligible), false)
        ->assertDontSee(route('ads.click', $draft), false)
        ->assertDontSee(route('ads.click', $future), false)
        ->assertDontSee(route('ads.click', $expired), false);
});

test('no unmanaged fallback advertisement is shown when no campaign is eligible', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('المعرفة وراء الأدوات')
        ->assertDontSee('data-view-endpoint', false);
});

test('public campaign markup avoids common blocking signatures', function () {
    $campaign = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'status' => AdCampaignStatus::Active,
    ]);

    $content = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($content)
        ->not->toContain('/ads/')
        ->not->toContain('ad-link')
        ->not->toContain('data-ad-')
        ->not->toContain('aria-label="إعلان')
        ->not->toContain('aria-label="'.e($campaign->alt_text).'"')
        ->not->toContain('absolute top-2 right-2 z-10 rounded-full')
        ->toContain('media-card-link')
        ->toContain('data-open-endpoint')
        ->toContain('data-view-endpoint')
        ->toContain(Storage::disk('public')->url($campaign->image_path));
});

test('a bottom campaign is rendered after the frequently asked questions', function () {
    $campaign = AdCampaign::factory()->create([
        'placement' => AdPlacement::Bottom,
        'status' => AdCampaignStatus::Active,
    ]);

    $content = $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(route('ads.click', $campaign), false)
        ->assertSee(Storage::disk('public')->url($campaign->image_path), false)
        ->getContent();

    expect(strpos($content, route('ads.click', $campaign)))
        ->toBeGreaterThan(strpos($content, 'id="faq"'));
});

test('the home side campaign keeps its standard height instead of stretching with the tools', function () {
    AdCampaign::factory()->create([
        'placement' => AdPlacement::Side,
        'status' => AdCampaignStatus::Active,
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('xl:grid-cols-[minmax(0,1fr)_260px]', false)
        ->assertSee('min-h-72 w-full max-w-[300px] justify-self-center xl:sticky xl:top-25 xl:h-[620px] xl:max-w-none', false)
        ->assertDontSee('min-h-72 lg:h-full', false);
});

test('home campaigns surround the tool directory in their configured placements', function () {
    $top = AdCampaign::factory()->create(['placement' => AdPlacement::Top, 'status' => AdCampaignStatus::Active]);
    $side = AdCampaign::factory()->create(['placement' => AdPlacement::Side, 'status' => AdCampaignStatus::Active]);
    $bottom = AdCampaign::factory()->create(['placement' => AdPlacement::Bottom, 'status' => AdCampaignStatus::Active]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();
    $toolSection = (string) str($html)->between('id="tools"', '</section>');

    expect(strpos($html, route('ads.click', $top)))->toBeLessThan(strpos($html, 'id="tools"'))
        ->and($toolSection)->toContain(route('ads.click', $side))
        ->and(strpos($html, route('ads.click', $bottom)))->toBeGreaterThan(strpos($html, 'id="platforms"'));
});

test('signed in page visits do not create local traffic metrics', function () {
    $this->withoutDefer();
    $firstVisitor = User::factory()->create();
    $secondVisitor = User::factory()->create();

    $this->actingAs($firstVisitor)->get(route('home'))->assertSuccessful();
    $this->actingAs($firstVisitor)->get(route('home'))->assertSuccessful();
    $this->actingAs($secondVisitor)->get(route('home'))->assertSuccessful();

    expect(DailyMetric::query()->count())->toBe(0)
        ->and(UniqueMetricEvent::query()->count())->toBe(0);
});

test('anonymous page visits do not create local traffic metrics', function (string $routeName) {
    $this->withoutDefer();
    $this->withCookie(VisitorIdentity::COOKIE_NAME, fake()->uuid());

    $this->get(route($routeName))->assertSuccessful();
    $this->get(route($routeName))->assertSuccessful();

    expect(DailyMetric::query()->count())->toBe(0)
        ->and(UniqueMetricEvent::query()->count())->toBe(0);
})->with(['home', 'tools.wheel', 'tools.qr', 'tools.certificates', 'tools.short-url', 'tools.smart-board', 'tools.typing-trainer', 'tools.screen-recorder']);

test('retired site visit metrics cannot be incremented', function () {
    expect(fn () => app(MetricService::class)->increment('site_visits'))
        ->toThrow(InvalidArgumentException::class);
});

test('expired campaigns reject impressions and clicks', function () {
    $campaign = AdCampaign::factory()->create([
        'status' => AdCampaignStatus::Active,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->subMinute(),
    ]);

    $this->post(route('ads.impression', $campaign))->assertNotFound();
    $this->post(route('ads.click', $campaign))->assertNotFound();
});

test('campaign media uses a direct neutral public storage URL', function () {
    $campaign = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'image_path' => 'campaign-media/example.webp',
        'status' => AdCampaignStatus::Active,
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(Storage::disk('public')->url($campaign->image_path), false)
        ->assertDontSee("/c/{$campaign->id}/media", false);
});

test('legacy campaign media can be copied to the neutral storage directory', function () {
    Storage::fake('public');
    Storage::disk('public')->put('ads/legacy.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));

    $campaign = AdCampaign::factory()->create(['image_path' => 'ads/legacy.gif']);

    $this->artisan('campaign-media:migrate')->assertSuccessful();

    expect($campaign->refresh()->image_path)->toBe('campaign-media/legacy.gif');
    Storage::disk('public')->assertExists('campaign-media/legacy.gif');
    Storage::disk('public')->assertExists('ads/legacy.gif');
});

test('page seo settings are rendered and noindex pages are removed from the sitemap', function () {
    SeoSetting::factory()->create([
        'title' => 'عنوان مخصص',
        'description' => 'وصف مخصص لمحركات البحث',
        'allow_indexing' => false,
    ]);

    $this->app->instance('env', 'production');

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('<title>عنوان مخصص</title>', false)
        ->assertSee('noindex,follow', false);

    $this->get(route('robots'))
        ->assertSuccessful()
        ->assertSee('Allow: /')
        ->assertSee('Sitemap: '.route('sitemap'));

    $this->get(route('sitemap'))
        ->assertSuccessful()
        ->assertDontSee('<loc>'.route('home').'</loc>', false)
        ->assertSee('<loc>'.route('tools.wheel').'</loc>', false)
        ->assertSee('<loc>'.route('tools.short-url').'</loc>', false);
});

test('svg advertising uploads are rejected', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->post(route('admin.ad-campaigns.store'), [
            'title' => 'إعلان',
            'image' => UploadedFile::fake()->createWithContent('bad.svg', '<svg></svg>'),
            'target_url' => 'https://example.com',
            'alt_text' => 'إعلان تجريبي',
            'placement' => AdPlacement::Top->value,
            'status' => AdCampaignStatus::Active->value,
            'weight' => 1,
        ])
        ->assertSessionHasErrors('image');
});

test('administrators can create and replace advertising campaign gif images', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==');
    $campaignData = [
        'title' => 'إعلان متحرك',
        'target_url' => 'https://example.com/campaign',
        'alt_text' => 'إعلان تجريبي متحرك',
        'placement' => AdPlacement::Top->value,
        'status' => AdCampaignStatus::Active->value,
        'weight' => 1,
    ];

    $this->actingAs($admin)
        ->get(route('admin.ad-campaigns.create'))
        ->assertSuccessful()
        ->assertSee('accept=".jpg,.jpeg,.png,.webp,.gif"', false)
        ->assertSee('data-ad-placement-select', false)
        ->assertSee('data-image-dimensions="1200 × 300 بكسل"', false)
        ->assertSee('data-image-dimensions="300 × 600 بكسل"', false)
        ->assertSee('<strong data-ad-placement-dimensions>1200 × 300 بكسل</strong>', false)
        ->assertSee('المقاس المقترح:')
        ->assertSee('(العرض × الارتفاع)');

    $this->actingAs($admin)
        ->post(route('admin.ad-campaigns.store'), [
            ...$campaignData,
            'image' => UploadedFile::fake()->createWithContent('campaign.gif', $gif),
        ])
        ->assertRedirect(route('admin.ad-campaigns.index'));

    $campaign = AdCampaign::query()->latest('id')->firstOrFail();
    $originalImagePath = $campaign->image_path;
    expect($originalImagePath)->toStartWith('campaign-media/');
    Storage::disk('public')->assertExists($originalImagePath);

    $this->actingAs($admin)
        ->put(route('admin.ad-campaigns.update', $campaign), [
            ...$campaignData,
            'image' => UploadedFile::fake()->createWithContent('replacement.gif', $gif),
        ])
        ->assertRedirect(route('admin.ad-campaigns.index'));

    $replacementImagePath = $campaign->refresh()->image_path;
    expect($replacementImagePath)->toEndWith('.gif')->not->toBe($originalImagePath);
    Storage::disk('public')->assertExists($replacementImagePath);
    Storage::disk('public')->assertMissing($originalImagePath);
});
