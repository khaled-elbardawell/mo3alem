<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the screen recorder opens as an immersive local application for guests', function () {
    $response = $this->get(route('tools.screen-recorder'));

    $response->assertSuccessful()
        ->assertSee('data-screen-recorder', false)
        ->assertSee('id="screenRecorderPreviewCanvas"', false)
        ->assertSee('id="screenRecorderSetupDialog"', false)
        ->assertSee('class="screen-recorder-mode-icon"', false)
        ->assertSee('<svg viewBox="0 0 24 24">', false)
        ->assertSee('id="screenRecorderTracks"', false)
        ->assertSee('class="screen-recorder-split-button"', false)
        ->assertSee('id="screenRecorderSplitHint"', false)
        ->assertSee('data-background-color="transparent"', false)
        ->assertSee('id="screenRecorderExportDialog"', false)
        ->assertSee('data-tool-brand', false)
        ->assertSee('استوديو التسجيل')
        ->assertSee('id="screenRecorderSaveBtn"', false)
        ->assertSee('id="screenRecorderBlankBtn"', false)
        ->assertSee('id="screenRecorderFullscreenBtn"', false)
        ->assertSee('id="screenRecorderLivePreview"', false)
        ->assertSee('id="screenRecorderHelpDialog"', false)
        ->assertSee('data-mobile-panel="preview"', false)
        ->assertDontSee('id="screenRecorderMobileBlocker"', false)
        ->assertSee('محفوظ محليًا فقط')
        ->assertSee('لن يُرفع أي تسجيل إلى السيرفر')
        ->assertDontSee('class="site-header', false)
        ->assertDontSee('class="site-footer', false)
        ->assertDontSee('fa-chalkboard-user', false)
        ->assertDontSee('fa-xmark', false)
        ->assertDontSee('data-view-endpoint', false);

    expect($response->viewData('screenRecorderConfig'))->toMatchArray([
        'schemaVersion' => 1,
        'limits' => [
            'maxDurationSeconds' => 3600,
            'maxWidth' => 1920,
            'maxHeight' => 1080,
            'maxFps' => 30,
        ],
        'aspectRatios' => ['16:9', '9:16', '1:1', '4:3'],
    ]);
});

test('authenticated users use the same local only recorder', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('tools.screen-recorder'))
        ->assertSuccessful()
        ->assertSee('data-screen-recorder', false)
        ->assertSee('مشاريعي')
        ->assertSee('لن يُرفع أي تسجيل إلى السيرفر');
});

test('the home page promotes the screen recorder', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('data-tool-card="screen-recorder"', false)
        ->assertSee(route('tools.screen-recorder'), false);
});

test('the recorder exposes no server media upload routes', function () {
    $recorderRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains($route->uri(), 'screen-recorder'));

    expect($recorderRoutes)->toHaveCount(1)
        ->and($recorderRoutes->first()->methods())->toContain('GET')
        ->not->toContain('POST', 'PUT', 'PATCH', 'DELETE');
});

test('the recorder client never sends project media over the network', function () {
    $clientSource = collect(glob(resource_path('js/screen-recorder/*.js')))
        ->map(fn (string $path): string => file_get_contents($path))
        ->implode("\n");

    expect($clientSource)
        ->not->toContain('fetch(')
        ->not->toContain('XMLHttpRequest')
        ->not->toContain('sendBeacon(')
        ->not->toContain('axios.');
});
