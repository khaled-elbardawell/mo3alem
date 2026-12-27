<?php

test('focused tools share one accessible home brand with their own tool name', function (string $route, string $title) {
    $response = $this->get(route($route))->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
    $xpath = new DOMXPath($document);
    $brands = $xpath->query('//header//a[@data-tool-brand]');

    expect($brands->length)->toBe(1);
    $brand = $brands->item(0);
    expect($brand->getAttribute('href'))->toBe(route('home'))
        ->and($brand->getAttribute('aria-label'))->toBe('العودة إلى الرئيسية')
        ->and($xpath->query('.//img', $brand)->length)->toBe(1)
        ->and($xpath->query('.//img', $brand)->item(0)->getAttribute('src'))->toBe(asset('assets/icon.png'))
        ->and(trim($xpath->query('.//strong', $brand)->item(0)->textContent))->toBe($title);
})->with([
    ['tools.wheel', 'عجلة الأسماء'],
    ['tools.certificates', 'إنشاء الشهادات'],
    ['tools.smart-board', 'السبورة الذكية'],
    ['tools.qr', 'إنشاء رمز QR'],
    ['tools.short-url', 'اختصار الروابط'],
    ['tools.screen-recorder', 'استوديو التسجيل'],
    ['tools.typing-trainer', 'مدرب الطباعة'],
]);

test('public tools use either their focused toolbar or the compact page header', function (string $route, string $title, string $current, string $icon) {
    if ($route === 'tools.typing-trainer') {
        $this->get(route($route))->assertSuccessful()
            ->assertSee('aria-label="شريط أداة الطباعة"', false)
            ->assertSee('data-tool-brand', false)->assertSee($title)
            ->assertDontSee('data-tool-page-header', false);

        return;
    }
    if ($route === 'tools.short-url') {
        $this->get(route($route))
            ->assertSuccessful()
            ->assertSee('aria-label="شريط أداة اختصار الروابط"', false)
            ->assertSee('aria-label="العودة إلى الرئيسية"', false)
            ->assertSee($current)
            ->assertDontSee('data-tool-page-header', false);

        return;
    }

    if ($route === 'tools.qr') {
        $this->get(route($route))
            ->assertSuccessful()
            ->assertSee('aria-label="شريط أداة QR"', false)
            ->assertSee('aria-label="العودة إلى الرئيسية"', false)
            ->assertSee($current)
            ->assertDontSee('data-tool-page-header', false);

        return;
    }

    if ($route === 'tools.certificates') {
        $this->get(route($route))
            ->assertSuccessful()
            ->assertSee('aria-label="شريط أداة الشهادات"', false)
            ->assertSee('aria-label="العودة إلى الرئيسية"', false)
            ->assertSee($current)
            ->assertSee('الأدوات')
            ->assertDontSee('data-tool-page-header', false);

        return;
    }

    if ($route === 'tools.wheel') {
        $this->get(route($route))
            ->assertSuccessful()
            ->assertSee('aria-label="شريط أداة العجلة"', false)
            ->assertSee('aria-label="العودة إلى الرئيسية"', false)
            ->assertSee($current)
            ->assertSee($icon, false);

        return;
    }

    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('data-tool-page-header', false)
        ->assertSee('aria-label="مسار التنقل"', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee($title)
        ->assertSee($current)
        ->assertSee($icon, false);
})->with([
    'wheel' => ['tools.wheel', 'أداة عجلة الأسماء العشوائية', 'عجلة الأسماء', 'fa-dharmachakra'],
    'qr' => ['tools.qr', 'أداة إنشاء رمز QR', 'إنشاء رمز QR', 'fa-qrcode'],
    'short-url' => ['tools.short-url', 'أداة اختصار الروابط', 'اختصار الروابط', 'fa-link'],
    'certificates' => ['tools.certificates', 'أداة إنشاء الشهادات', 'إنشاء الشهادات', 'fa-award'],
    'typing-trainer' => ['tools.typing-trainer', 'مدرب الطباعة بالعربية والإنجليزية', 'مدرب الطباعة', 'fa-keyboard'],
]);
