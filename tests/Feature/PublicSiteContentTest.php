<?php

use App\Enums\Site\SeoPage;
use App\Models\Classroom;
use App\Models\Faq;
use App\Models\SeoSetting;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;

test('public pages share navigation and configured footer icons without shadda', function (string $routeName) {
    URL::forceRootUrl('http://localhost');
    Vite::useHotFile(storage_path('framework/testing/public-site.hot'));
    $response = $this->get(route($routeName))->assertSuccessful();
    $html = $response->getContent();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);

    foreach (['التنقل الرئيسي', 'التنقل على الهاتف'] as $label) {
        $links = $xpath->query('//nav[@aria-label="'.$label.'"]/a');
        expect(array_map(fn (DOMNode $link): string => trim($link->textContent), iterator_to_array($links)))
            ->toBe(['الرئيسية', 'الأدوات', 'من نحن', 'الأسئلة الشائعة']);
    }

    $footerLinks = $xpath->query('//nav[@aria-label="روابط الفوتر"]/a');
    expect(array_map(fn (DOMNode $link): string => trim($link->textContent), iterator_to_array($footerLinks)))
        ->toBe(['من نحن', 'الأسئلة الشائعة', 'سياسة الخصوصية'])
        ->and($xpath->query('//nav[@aria-label="روابط معلم"]/a/i'))->toHaveCount(3)
        ->and($html)->not->toContain("\u{0651}");

    if (getenv('PUBLIC_SITE_BROWSER_FIXTURES')) {
        $directory = storage_path('framework/testing/public-site');
        File::ensureDirectoryExists($directory);
        File::put($directory.'/'.$routeName.'.html', $html);
    }
})->with(['home', 'about', 'faqs.index', 'privacy-policy']);

test('platform cards use the requested order and descriptions', function () {
    $response = $this->get(route('home'))->assertSuccessful();
    $platforms = (string) str($response->getContent())->after('id="platforms"')->before('</section>');

    expect(strpos($platforms, 'https://enjazzy.com/'))->toBeLessThan(strpos($platforms, 'https://www.mahak-ksa.com/'))
        ->and(strpos($platforms, 'https://www.mahak-ksa.com/'))->toBeLessThan(strpos($platforms, 'https://cmp-tch.com/'));
    $response->assertSee('منصات تعليمية')->assertDontSee('منصاتنا التعليمية');
    expect($response->original->getData())->not->toHaveKey('faqs');
});

test('classrooms omit the typing challenge shortcut while challenges remain available', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $this->actingAs($teacher)->get(route('teacher.classrooms.show', $classroom))->assertSuccessful()
        ->assertDontSee(route('teacher.typing.create', ['classroom' => $classroom->id]), false)
        ->assertDontSee('تحدي طباعة');
    $this->get(route('teacher.typing.create'))->assertSuccessful();
});

test('new informational pages have SEO defaults and canonical routes', function (SeoPage $page) {
    $this->get(route($page->routeName()))->assertSuccessful()
        ->assertViewHas('seo', fn (SeoSetting $seo): bool => $seo->page_key === $page->value && filled($seo->title));
})->with([SeoPage::About, SeoPage::Faq]);

test('the copy migration removes only shadda from editorial text and preserves other data', function () {
    $text = "نظ\u{0651}م أعمالَك";
    $expected = 'نظم أعمالَك';
    $faq = Faq::factory()->create(['question' => $text, 'answer' => $text.' — منصاتنا التعليمية']);
    $setting = SiteSetting::factory()->create(['privacy_policy' => '# '.$text, 'privacy_policy_updated_at' => now()->subDay()]);
    $seo = SeoSetting::factory()->create(['title' => $text, 'description' => $text, 'og_title' => null]);
    $user = User::factory()->create(['name' => $text]);
    $originalUser = $user->fresh()->getRawOriginal();
    $originalSettings = $setting->getRawOriginal();
    Cache::put('seo:page:home', 'stale', 300);

    $migration = require database_path('migrations/2026_12_31_235906_remove_shadda_from_public_site_copy.php');
    $migration->up();
    $migration->up();

    expect($faq->fresh()->question)->toBe($expected)
        ->and($faq->fresh()->answer)->toBe($expected.' — منصات تعليمية')
        ->and($setting->fresh()->privacy_policy)->toBe('# '.$expected)
        ->and($setting->fresh()->getRawOriginal('privacy_policy_updated_at'))->toBe($originalSettings['privacy_policy_updated_at'])
        ->and($setting->fresh()->getRawOriginal('footer_links'))->toBe($originalSettings['footer_links'])
        ->and($seo->fresh()->title)->toBe($expected)
        ->and($seo->fresh()->og_title)->toBeNull()
        ->and(Cache::has('seo:page:home'))->toBeFalse()
        ->and($user->fresh()->getRawOriginal())->toBe($originalUser);
});

test('application copy and seed data do not reintroduce shadda', function () {
    $offenders = [];

    foreach ([app_path(), resource_path(), database_path('seeders'), database_path('factories')] as $directory) {
        foreach (File::allFiles($directory) as $file) {
            if (in_array($file->getExtension(), ['php', 'js', 'json', 'css'], true) && str_contains($file->getContents(), "\u{0651}")) {
                $offenders[] = $file->getRelativePathname();
            }
        }
    }

    expect($offenders)->toBe([]);
});
