<?php

use App\Models\ShortLink;
use App\Models\ShortLinkDailyStat;
use App\Models\User;
use Illuminate\Support\Facades\File;

test('the public short url page lets guests prepare a link before signing in', function () {
    $this->get(route('tools.short-url'))
        ->assertSuccessful()
        ->assertViewIs('site.tools.short-url')
        ->assertSee('aria-label="شريط أداة اختصار الروابط"', false)
        ->assertSee('data-tool-brand', false)
        ->assertSee('data-short-link-fullscreen', false)
        ->assertDontSee('data-tool-page-header', false)
        ->assertDontSee('id="siteHeader"', false)
        ->assertDontSee('<footer', false)
        ->assertDontSee('id="backToTopBtn"', false)
        ->assertSee('اختصار الروابط')
        ->assertSee('data-short-link-create', false)
        ->assertSee('data-can-create="false"', false)
        ->assertSee('data-creation-mode', false)
        ->assertSee('data-custom-alias-fields', false)
        ->assertSee('تلقائي وسريع')
        ->assertSee('رابط مخصص')
        ->assertSee('تسجيل الدخول والمتابعة')
        ->assertSee(route('tools.short-url.auth', 'login'), false)
        ->assertSee(route('tools.short-url.auth', 'register'), false)
        ->assertSee('action="'.route('short-links.store').'"', false)
        ->assertDontSee('data-short-link-result', false);
});

test('short url authentication actions remember the tool as the intended destination', function (string $action) {
    $this->get(route('tools.short-url.auth', $action))
        ->assertRedirect(route($action));

    expect(session('url.intended'))->toBe(route('tools.short-url'));
})->with(['login', 'register']);

test('logging in from the short url tool returns to the tool', function () {
    $user = User::factory()->create();

    $this->get(route('tools.short-url.auth', 'login'));

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('tools.short-url'));

    $this->assertAuthenticatedAs($user);
});

test('registering from the short url tool returns to the tool', function () {
    $this->get(route('tools.short-url.auth', 'register'));

    $this->post(route('register'), [
        'name' => 'مستخدم جديد',
        'email' => 'short-url-user@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('tools.short-url'));

    $this->assertAuthenticated();
});

test('a verified user sees the creation form and its latest result', function () {
    $user = User::factory()->create();
    $shortLink = ShortLink::factory()->for($user)->create([
        'title' => 'رابط الصف',
        'slug' => 'class-link',
    ]);

    $this->actingAs($user)
        ->get(route('tools.short-url', ['short_link' => $shortLink]))
        ->assertSuccessful()
        ->assertSee('action="'.route('short-links.store').'"', false)
        ->assertSee('data-short-link-create', false)
        ->assertSee('data-can-create="true"', false)
        ->assertSee('data-creation-mode', false)
        ->assertSee('data-custom-alias-fields', false)
        ->assertSee('data-expiry-toggle', false)
        ->assertSee('data-short-link-result', false)
        ->assertSee('data-short-link-workspace', false)
        ->assertSee('action="'.route('short-links.slug.update', $shortLink).'"', false)
        ->assertSee('data-short-link-slug', false)
        ->assertSee('data-save-short-link-slug', false)
        ->assertSee('data-toggle-slug-editor', false)
        ->assertSee('data-toggle-qr-customizer', false)
        ->assertSee('data-create-another-short-link', false)
        ->assertSee('data-close-slug-editor', false)
        ->assertSee('id="shortLinkSlugDialog"', false)
        ->assertSee('data-slug-status', false)
        ->assertSee('id="shortLinkQrDialog"', false)
        ->assertSee('data-qr-customizer', false)
        ->assertSee('data-save-qr-design', false)
        ->assertSee('data-qr-style', false)
        ->assertSee('data-qr-color', false)
        ->assertSee('نسخ')
        ->assertSee(route('short-links.redirect', $shortLink->slug), false)
        ->assertSee(route('short-links.qr', $shortLink), false)
        ->assertSee('data-download-qr="png"', false)
        ->assertSee('data-download-qr="svg"', false)
        ->assertSee(route('user.short-links.show', $shortLink), false)
        ->assertDontSee('اسم داخلي (اختياري)')
        ->assertDontSee('تفعيل الرابط فورًا');
});

test('unverified teachers can create short links without a verification prompt', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('tools.short-url'))
        ->assertSuccessful()
        ->assertSee('data-tool-brand', false)
        ->assertDontSee('فعّل بريدك')
        ->assertSee('data-short-link-create', false)
        ->assertSee('data-can-create="true"', false);
});

test('the focused short link tool only opens links belonging to the current user', function () {
    $link = ShortLink::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('tools.short-url', ['short_link' => $link]))
        ->assertNotFound();
});

test('short link browser fixtures render the real guest editor and saved result', function () {
    if (! getenv('SHORT_LINK_BROWSER_FIXTURES')) {
        $this->markTestSkipped('Browser fixtures are generated only when requested.');
    }

    $directory = storage_path('framework/testing/short-links');
    File::ensureDirectoryExists($directory);
    File::put($directory.'/guest.html', $this->get(route('tools.short-url'))->assertSuccessful()->getContent());

    $user = User::factory()->create();
    $this->actingAs($user);
    File::put($directory.'/editor.html', $this->get(route('tools.short-url'))->assertSuccessful()->getContent());
    $link = ShortLink::factory()->for($user)->create(['slug' => 'class-link']);
    File::put($directory.'/saved.html', $this->get(route('tools.short-url', ['short_link' => $link]))->assertSuccessful()->getContent());
    File::put($directory.'/qr.svg', $this->get(route('short-links.qr', $link))->assertSuccessful()->getContent());

    $this->actingAs(User::factory()->unverified()->create());
    File::put($directory.'/unverified.html', $this->get(route('tools.short-url'))->assertSuccessful()->getContent());
});

test('the dashboard lists searches and sorts the current users short links', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $popular = ShortLink::factory()->for($user)->create([
        'title' => 'رابط العلوم',
        'slug' => 'science-class',
        'visit_count' => 50,
    ]);
    ShortLink::factory()->for($user)->create([
        'title' => 'رابط الرياضيات',
        'slug' => 'math-class',
        'visit_count' => 5,
    ]);
    ShortLink::factory()->for($otherUser)->create(['title' => 'رابط مستخدم آخر']);

    $this->actingAs($user)
        ->get(route('dashboard', ['section' => 'links', 'search' => 'science', 'sort' => 'visits']))
        ->assertSuccessful()
        ->assertSee('روابطي')
        ->assertSee('رابط العلوم')
        ->assertSee('/short/science-class')
        ->assertSee(route('user.short-links.show', $popular), false)
        ->assertDontSee('رابط الرياضيات')
        ->assertDontSee('رابط مستخدم آخر');
});

test('the detail page renders selected period analytics and management actions', function () {
    $user = User::factory()->create();
    $shortLink = ShortLink::factory()->for($user)->create([
        'title' => 'رابط الإحصائيات',
        'slug' => 'analytics-link',
        'visit_count' => 15,
        'unique_visit_count' => 8,
    ]);
    ShortLinkDailyStat::factory()->for($shortLink)->create([
        'date' => today(),
        'visits' => 6,
        'unique_visits' => 4,
    ]);

    $this->actingAs($user)
        ->get(route('user.short-links.show', ['shortLink' => $shortLink, 'period' => '7']))
        ->assertSuccessful()
        ->assertViewHas('period', '7')
        ->assertSee('إجمالي الزيارات')
        ->assertSee('زيارات فريدة يوميًا')
        ->assertSee('data-visit-chart', false)
        ->assertSee('data-chart-series="visits"', false)
        ->assertSee('data-chart-series="unique-visits"', false)
        ->assertSee('عرض جدول البيانات')
        ->assertSee(route('short-links.update', $shortLink), false)
        ->assertSee(route('short-links.destroy', $shortLink), false)
        ->assertSee('data-copy-short-link', false)
        ->assertSee('data-download-qr="png"', false);
});

test('the short link javascript shares qr conversion helpers with the qr tool', function () {
    $shortLinkScript = file_get_contents(resource_path('js/short-links.js'));
    $qrToolScript = file_get_contents(resource_path('js/qr-tool.js'));
    $sharedScript = file_get_contents(resource_path('js/qr-downloads.js'));

    expect($shortLinkScript)
        ->toContain('svgToPngBlob')
        ->toContain('data-download-qr')
        ->toContain('data-short-link-create')
        ->toContain('data-short-link-slug-form')
        ->toContain('panelIsHidden')
        ->toContain('setPanelOpen')
        ->toContain('data-create-another-short-link')
        ->toContain('closeSlugEditor')
        ->not->toContain('scrollIntoView')
        ->toContain('applyShortLinkResult')
        ->and($qrToolScript)
        ->toContain('from "./qr-downloads"')
        ->and($sharedScript)
        ->toContain('canvas.toBlob')
        ->toContain('image/svg+xml');
});
