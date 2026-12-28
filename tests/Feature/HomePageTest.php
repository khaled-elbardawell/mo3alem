<?php

use App\Models\DailyMetric;
use App\Models\User;
use App\Services\General\MetricService;
use Illuminate\Support\Facades\Cache;

test('the home page presents a direct tool directory', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertViewIs('site.home')
        ->assertSee(asset('assets/logo.png'), false)
        ->assertSee('id="toolSearch"', false)
        ->assertSee('data-tool-directory', false)
        ->assertSeeInOrder(['</header>', 'id="tools"', 'id="toolSearch"'], false)
        ->assertSee('<h1 class="text-3xl font-black text-[#111a35] sm:text-4xl">أدوات المعلم</h1>', false)
        ->assertDontSee('اختر أداتك وابدأ حصتك')
        ->assertDontSee('id="home"', false)
        ->assertSee('id="faq"', false)
        ->assertSee('id="backToTopBtn"', false)
        ->assertDontSee('id="activity"', false)
        ->assertDontSee('id="wheelCanvas"', false);
});

test('the directory shows eight tools and four useful filters', function () {
    $response = $this->get(route('home'))->assertSuccessful();
    expect(substr_count($response->getContent(), 'data-tool-card='))->toBe(8)
        ->and(substr_count($response->getContent(), 'data-tool-filter='))->toBe(4);
    foreach (['classrooms', 'wheel', 'qr', 'certificates', 'short-url', 'smart-board', 'typing-trainer', 'screen-recorder'] as $tool) {
        $response->assertSee('data-tool-card="'.$tool.'"', false);
    }
    $response->assertSee('٨ أدوات متاحة');
});

test('home questions cover every tool accounts classrooms and storage limitations', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();
    $faq = (string) str($html)->after('id="faq"')->before('</section>');

    foreach (['عجلة الأسماء', 'QR', 'الشهادات', 'اختصار الروابط', 'السبورة الذكية', 'مدرب الطباعة', 'تسجيل الشاشة', 'صفوفي وطلابي', 'CSV', 'XLSX', 'تحدّيات الطباعة', 'Google', 'المتصفح والجهاز نفسيهما', 'لا يزامنها', 'دعم المتصفح', 'محك', 'إنجازي'] as $topic) {
        expect($faq)->toContain($topic);
    }

    expect(substr_count($faq, '<details'))->toBe(14)
        ->and(substr_count($faq, '<summary'))->toBe(14);
});

test('the homepage omits global activity metrics', function () {
    DailyMetric::factory()->create(['spins' => 1250]);
    $response = $this->get(route('home'))->assertSuccessful();
    $response->assertDontSee('data-activity-card=', false)
        ->assertDontSee('data-count-value=', false);
    expect($response->original->getData())->not->toHaveKey('platformActivity');
});

test('platform activity cache is invalidated when a displayed metric changes', function () {
    Cache::put(MetricService::PLATFORM_ACTIVITY_CACHE_KEY, ['stale' => true], 300);

    app(MetricService::class)->increment('certificate_saved');

    expect(Cache::has(MetricService::PLATFORM_ACTIVITY_CACHE_KEY))->toBeFalse();
});

test('each tool card links directly to its tool', function () {
    $response = $this->get(route('home'))->assertSuccessful();
    foreach (['teacher.classrooms.index', 'tools.wheel', 'tools.qr', 'tools.certificates', 'tools.short-url', 'tools.smart-board', 'tools.typing-trainer', 'tools.screen-recorder'] as $routeName) {
        $response->assertSee('href="'.route($routeName).'"', false);
    }
    $response->assertSee('href="'.route('register').'"', false);
});

test('external platforms appear after the tool directory', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();
    expect(strpos($html, 'id="tools"'))->toBeLessThan(strpos($html, 'id="platforms"'))
        ->and(substr_count($html, 'target="_blank" rel="noopener noreferrer"'))->toBeGreaterThanOrEqual(3)
        ->and(substr_count($html, 'h-20 w-40 max-w-full object-contain object-right'))->toBe(3);
    foreach (['https://cmp-tch.com/', 'https://www.mahak-ksa.com/', 'https://enjazzy.com/'] as $url) {
        expect($html)->toContain($url);
    }
    foreach (['شرح علوم الحاسب', 'اقرأ النتائج بوضوح', 'تابع إنجاز طلابك'] as $benefit) {
        expect($html)->toContain($benefit);
    }
});

test('classrooms is the first tool for guests and signed in teachers', function (bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(User::factory()->create());
    }

    $response = $this->get(route('home'))->assertSuccessful();

    $response->assertSeeInOrder([
        'data-tool-grid',
        'data-tool-card="classrooms"',
        'href="'.route('teacher.classrooms.index').'"',
        'إدارة الصفوف',
        'data-tool-card="wheel"',
    ], false);

    expect(substr_count($response->getContent(), 'data-tool-card="classrooms"'))->toBe(1);
})->with(['guest' => false, 'teacher' => true]);

test('the classroom tool returns guests to their classrooms after login', function () {
    $teacher = User::factory()->create();

    $this->get(route('teacher.classrooms.index'))
        ->assertRedirectToRoute('login')
        ->assertSessionHas('url.intended', route('teacher.classrooms.index'));

    $this->get(route('login'))->assertSuccessful();

    $this->post(route('login'), ['email' => $teacher->email, 'password' => 'password'])
        ->assertRedirectToRoute('teacher.classrooms.index')
        ->assertSessionMissing('url.intended');

    $this->assertAuthenticatedAs($teacher);
    $this->get(route('teacher.classrooms.index'))
        ->assertSuccessful()
        ->assertViewIs('teacher.classrooms.index');
});

test('the classroom tool opens the classroom workspace directly for signed in teachers', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('teacher.classrooms.index'))
        ->assertSuccessful()
        ->assertViewIs('teacher.classrooms.index');
});

test('the public header navigates to tools platforms and faq', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();
    $header = (string) str($html)->between('<header', '</header>');
    foreach (['tools', 'platforms', 'faq'] as $section) {
        expect($header)->toContain('data-scrollspy-target="'.$section.'"');
    }
    expect($header)->not->toContain('href="'.route('tools.wheel').'"');
});

test('the shared entry loads the directory and campaign tracking separately', function () {
    $entry = file_get_contents(resource_path('js/app.js'));
    $directory = file_get_contents(resource_path('js/home/index.js'));
    $campaigns = file_get_contents(resource_path('js/campaigns/tracking.js'));
    expect($entry)->toContain('import("./home/index.js")')
        ->toContain('import "./campaigns/tracking.js"')
        ->toContain('function setupPublicScrollSpy()')
        ->and($directory)->toContain('[data-tool-search]')
        ->toContain('[data-tool-filter]')
        ->and($campaigns)->toContain('data-view-endpoint');
});

test('the wheel uses a focused workspace with a route back to the public site', function () {
    $response = $this->get(route('tools.wheel'))
        ->assertSuccessful()
        ->assertViewIs('site.tools.wheel')
        ->assertSee('id="wheelCanvas"', false)
        ->assertDontSee('class="stats-section', false)
        ->assertDontSee('class="faq-section', false)
        ->assertDontSee('id="faq"', false)
        ->assertSee('aria-label="شريط أداة العجلة"', false)
        ->assertSee('aria-label="العودة إلى الرئيسية"', false)
        ->assertSee(route('home'), false)
        ->assertSee(asset('assets/icon.png'), false);

    expect(substr_count($response->getContent(), '<header'))->toBe(1)
        ->and(substr_count($response->getContent(), '<footer'))->toBe(0)
        ->and(substr_count($response->getContent(), 'id="backToTopBtn"'))->toBe(0)
        ->and((string) str($response->getContent())->between('<header', '</header>'))
        ->not->toContain('data-scrollspy-target');
});

test('the shared back to top control is initialized outside the wheel experience', function () {
    $script = file_get_contents(resource_path('js/app.js'));

    expect($script)
        ->toContain('function setupBackToTopButton()')
        ->toContain('setupBackToTopButton();')
        ->toContain('window.addEventListener("scroll", updateVisibility, { passive: true })')
        ->toContain('behavior: prefersReducedMotion ? "auto" : "smooth"');
});

test('competition query links redirect to the tool page', function () {
    $this->get(route('home', ['competition' => 123]))
        ->assertRedirectToRoute('tools.wheel', ['competition' => 123]);
});
