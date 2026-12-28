<?php

use App\Enums\Site\AdCampaignStatus;
use App\Enums\Site\AdPlacement;
use App\Models\AdCampaign;
use App\Models\QrCode;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

test('the qr tool presents an easy guest flow and all customization controls', function () {
    $response = $this->get(route('tools.qr'))
        ->assertSuccessful()
        ->assertSee('id="qrRibbon"', false)
        ->assertSee('id="qrEditorShell"', false)
        ->assertSee('id="qrEditorRail"', false)
        ->assertSee('id="qrForm"', false)
        ->assertSee('data-qr-sidebar-panel="content"', false)
        ->assertSee('data-qr-sidebar-panel="appearance"', false)
        ->assertSee('data-qr-sidebar-panel="center"', false)
        ->assertSee('data-qr-sidebar-panel="frames"', false)
        ->assertSee('data-qr-sidebar-tab="content"', false)
        ->assertSee('name="content_type"', false)
        ->assertSee('name="mode"', false)
        ->assertSee('value="static"', false)
        ->assertSee('value="dynamic"', false)
        ->assertSee('id="qrDynamicSettings"', false)
        ->assertSee('id="qrDynamicAccountPrompt"', false)
        ->assertSee('id="qrDynamicLockedState"', false)
        ->assertSee('id="qrPublicUrl"', false)
        ->assertSee('data-qr-primary-label="full"', false)
        ->assertSee('فعّل QR الديناميكي بحساب مجاني')
        ->assertSee('سجّل الدخول لحفظ الرابط')
        ->assertSee('إنشاء حساب مجاني')
        ->assertSee(route('tools.qr.auth', 'register'), false)
        ->assertSee(route('tools.qr.auth', 'login'), false)
        ->assertSee('value="url"', false)
        ->assertSee('value="text"', false)
        ->assertSee('value="wifi"', false)
        ->assertSee('id="qrCenterText" maxlength="15"', false)
        ->assertSee(asset('assets/qr-shapes/مربع كلاسيكي.png'), false)
        ->assertSee(asset('assets/qr-shapes/نقاط ودوائر.png'), false)
        ->assertSee(asset('assets/qr-shapes/مستديرة ناعم.png'), false)
        ->assertDontSee('value="extra-rounded"', false)
        ->assertDontSee('value="elegant"', false)
        ->assertDontSee(asset('assets/qr-shapes/مستدير جدا.png'), false)
        ->assertDontSee(asset('assets/qr-shapes/انيق.png'), false)
        ->assertSee('value="none" checked', false)
        ->assertSee('بدون قالب')
        ->assertDontSee('value="simple"', false)
        ->assertDontSee('value="card"', false)
        ->assertDontSee('value="education"', false)
        ->assertSee('id="qrPreviewImage"', false)
        ->assertSee('id="qrPreviewEmptyState"', false)
        ->assertSee('ابدأ بكتابة المحتوى')
        ->assertSee('أضف رابطًا أو نصًا، وسيظهر رمزك هنا تلقائيًا.')
        ->assertDontSee('value="https://cmp-tch.com"', false)
        ->assertDontSee('id="qrAuthenticatedActions"', false)
        ->assertDontSee('id="qrMyCodesLink"', false)
        ->assertSee('id="createNewQrLink"', false)
        ->assertSee('id="generateQrBtn"', false)
        ->assertSee('id="saveQrButtonLabel"', false)
        ->assertSee('id="renameQrTitleBtn"', false)
        ->assertSee('تنزيل ومشاركة')
        ->assertSee('id="qrExportDialog"', false)
        ->assertSee('id="qrStudio"', false)
        ->assertSee('id="qrMobilePreviewBtn"', false)
        ->assertSee('id="qrFullscreenBtn"', false)
        ->assertSee('data-tool-brand', false)
        ->assertDontSee('id="siteHeader"', false)
        ->assertDontSee('data-tool-page-header', false)
        ->assertDontSee('<footer', false)
        ->assertDontSee('id="backToTopBtn"', false)
        ->assertSee('PNG')
        ->assertSee('SVG');

    collect(range(1, 11))->each(fn (int $templateNumber) => $response
        ->assertSee('value="template-'.$templateNumber.'"', false)
        ->assertSee(asset('assets/qr-templates/'.$templateNumber.'.png'), false));
});

test('the focused qr workspace excludes campaign distractions', function () {
    $campaigns = collect(AdPlacement::cases())->mapWithKeys(fn (AdPlacement $placement): array => [
        $placement->value => AdCampaign::factory()->create([
            'placement' => $placement,
            'status' => AdCampaignStatus::Active,
        ]),
    ]);

    $response = $this->get(route('tools.qr'))
        ->assertSuccessful()
        ->assertDontSee('aria-label="إعلان', false);

    $campaigns->each(fn (AdCampaign $campaign) => $response
        ->assertDontSee('href="'.$campaign->target_url.'"', false)
        ->assertDontSee(route('ads.click', $campaign), false)
        ->assertDontSee(route('ads.impression', $campaign), false)
        ->assertDontSee(Storage::disk('public')->url($campaign->image_path), false));
});

test('a saved qr can be reopened in the editor by its owner', function () {
    $user = User::factory()->create();
    $qrCode = QrCode::factory()->for($user)->create([
        'title' => 'رمز النشاط المحفوظ',
        'payload' => ['url' => 'https://example.com/saved'],
    ]);

    $response = $this->actingAs($user)->get(route('tools.qr', ['qr' => $qrCode]));

    $response->assertSuccessful()
        ->assertSee('data-tool-brand', false)
        ->assertSee('id="qrAuthenticatedActions"', false)
        ->assertSee('id="qrMyCodesLink"', false)
        ->assertSee('id="createNewQrLink"', false)
        ->assertSee(route('dashboard', ['section' => 'qr']), false)
        ->assertSee('رموزي')
        ->assertSee('جديد');
    $response->assertDontSee('id="qrDynamicAccountPrompt"', false);
    if (getenv('QR_BROWSER_FIXTURES')) {
        File::ensureDirectoryExists(storage_path('framework/testing/qr'));
        File::put(storage_path('framework/testing/qr/saved.html'), $response->getContent());
    }
    expect($response->viewData('qrConfig')['savedQrCode'])
        ->toMatchArray([
            'id' => $qrCode->id,
            'title' => 'رمز النشاط المحفوظ',
            'payload' => ['url' => 'https://example.com/saved'],
        ])
        ->and($response->viewData('qrConfig')['limits']['savedQrCodes'])->toBe(5)
        ->and($response->viewData('qrConfig')['limits']['savedDynamicQrCodes'])->toBe(10)
        ->and($response->viewData('qrConfig')['usage']['savedQrCodes'])->toBe(1)
        ->and($response->viewData('qrConfig')['usage']['savedDynamicQrCodes'])->toBe(0);
});

test('the qr editor exposes separate quotas and owner scoped usage', function (int $staticCount, int $dynamicCount, string $fixture) {
    $user = User::factory()->create();
    QrCode::factory()->count($staticCount)->for($user)->create();
    QrCode::factory()->dynamic()->count($dynamicCount)->for($user)->create();
    QrCode::factory()->dynamic()->for($user)->create(['deleted_at' => now()]);
    QrCode::factory()->dynamic()->for(User::factory())->create();

    $response = $this->actingAs($user)->get(route('tools.qr'))->assertSuccessful()
        ->assertSee('يمكنك حفظ حتى 10 رموز QR ديناميكية في حسابك.');
    $config = $response->viewData('qrConfig');

    expect($config['limits'])->toMatchArray(['savedQrCodes' => 5, 'savedDynamicQrCodes' => 10])
        ->and($config['usage'])->toMatchArray([
            'savedQrCodes' => $staticCount + $dynamicCount,
            'savedDynamicQrCodes' => $dynamicCount,
        ]);

    if (getenv('QR_BROWSER_FIXTURES')) {
        File::ensureDirectoryExists(storage_path('framework/testing/qr'));
        File::put(storage_path('framework/testing/qr/'.$fixture.'.html'), $response->getContent());
    }
})->with([
    'static quota full' => [5, 9, 'static-limit'],
    'dynamic quota full' => [4, 10, 'dynamic-limit'],
]);

test('an unverified teacher can save dynamic qr codes', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('tools.qr'))
        ->assertSuccessful()
        ->assertDontSee('id="qrDynamicAccessPrompt"', false)
        ->assertDontSee('فعّل بريدك')
        ->assertViewHas('qrConfig', fn (array $config): bool => $config['canSave'] && $config['routes']['verification'] === null)
        ->assertDontSee('id="qrDynamicAccountPrompt"', false);
});

test('the qr account handoff preserves the intended editor destination', function () {
    $this->get(route('tools.qr.auth', 'register'))
        ->assertRedirect(route('register'));

    expect(session('url.intended'))->toBe(route('tools.qr'));
});

test('the dashboard includes a separate searchable qr section', function () {
    $user = User::factory()->create();
    $qrCode = QrCode::factory()->for($user)->create(['title' => 'رمز درس الكسور']);

    $this->actingAs($user)
        ->get(route('dashboard', ['section' => 'qr', 'search' => 'الكسور']))
        ->assertSuccessful()
        ->assertSee('رموز QR')
        ->assertSee('رمز درس الكسور')
        ->assertSee(route('tools.qr', ['qr' => $qrCode]), false);
});

test('the qr client keeps the draft through registration and supports both downloads', function () {
    $script = file_get_contents(resource_path('js/qr-tool.js'));

    expect($script)
        ->toContain('muallem-qr-draft-v1')
        ->toContain('pendingSave')
        ->toContain('localStorage.setItem')
        ->toContain('downloadQrPng')
        ->toContain('downloadQrSvg')
        ->toContain('new ClipboardItem')
        ->toContain('qr_generate')
        ->toContain('qrForm.addEventListener("change", schedulePreview)')
        ->toContain('showEmptyPreview')
        ->toContain('loadTemplateDataUrl')
        ->toContain('appendTemplate')
        ->toContain('getElementById("createNewQrLink")')
        ->toContain('activateSidebarPanel')
        ->toContain('activateSidebarPanel(tab.dataset.qrSidebarTab)')
        ->not->toContain('activateSidebarPanel(tab.dataset.qrSidebarTab, { scroll: true })')
        ->toContain('openExportFlow')
        ->toContain('exportDialog.showModal()')
        ->toContain('localStorage.removeItem(draftKey)')
        ->toContain('if (qrCodeLimitReached())')
        ->toContain('syncQrTitleUi')
        ->toContain('renameButton.addEventListener("click", openSaveFlow)')
        ->toContain('saveButtonLabel.textContent = isSavedQrCode ? "تعديل" : "حفظ"')
        ->toContain('workingTitle.textContent = title')
        ->toContain('pendingDynamicExport')
        ->toContain('currentQrCode?.public_url')
        ->toContain('dynamicChangesNeedSave')
        ->toContain('updatePrimaryAction')
        ->toContain('showDynamicLockedPreview')
        ->toContain('data-qr-register-link')
        ->toContain('سجّل الدخول لإنشاء الرمز')
        ->not->toContain('فعّل بريدك للمتابعة')
        ->toContain('احفظ وفعّل الرمز')
        ->not->toContain('افتح النشاط');
});

test('the public hub footer and sitemap link to the qr tool', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(route('tools.qr'), false);

    $this->app->instance('env', 'production');

    $this->get(route('sitemap'))
        ->assertSuccessful()
        ->assertSee(e(route('tools.qr')), false);
});
