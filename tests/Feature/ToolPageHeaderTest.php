<?php

test('public tools use either their focused toolbar or the compact page header', function (string $route, string $title, string $current, string $icon) {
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
