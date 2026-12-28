<?php

use App\Enums\General\UserRole;
use App\Models\AdminAuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\General\MarkdownRenderer;
use Database\Seeders\PrivacyPolicySeeder;

test('the seeded privacy policy is available to visitors through the footer', function () {
    $this->seed(PrivacyPolicySeeder::class);

    $this->get(route('home'))->assertSuccessful()
        ->assertSee('href="'.route('privacy-policy').'"', false);
    $this->get(route('privacy-policy'))->assertSuccessful()
        ->assertViewIs('site.privacy-policy')
        ->assertSee('سياسة الخصوصية')
        ->assertSee('البيانات التي تستخدمها المنصة')
        ->assertSee('تسجيل الشاشة والملفات المرفوعة')
        ->assertSee('آخر تحديث:')
        ->assertSee('<h2>كيف تُستخدم المعلومات؟</h2>', false)
        ->assertDontSee('لم يتم نشر سياسة الخصوصية بعد.');
});

test('administrators can edit formatted policy content without changing footer settings', function () {
    $setting = SiteSetting::factory()->create();
    $this->seed(PrivacyPolicySeeder::class);
    $original = $setting->fresh();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $content = "## سياسة محدّثة\n\nهذه **بيانات الحساب**.\n\n- الاسم\n- البريد الإلكتروني\n\n[تواصل](https://example.com/contact)";

    $this->actingAs($admin)->get(route('admin.privacy-policy.edit'))->assertSuccessful()
        ->assertSee('data-markdown-editor', false)
        ->assertSee($original->privacy_policy);
    $this->put(route('admin.privacy-policy.update'), ['content' => $content, 'footer_links' => []])
        ->assertRedirect(route('admin.privacy-policy.edit'))
        ->assertSessionHas('status', 'تم حفظ سياسة الخصوصية بنجاح.');

    expect($setting->fresh()->privacy_policy)->toBe($content)
        ->and($setting->fresh()->footer_links)->toBe($original->footer_links);
    $this->get(route('privacy-policy'))->assertSuccessful()
        ->assertSee('<h2>سياسة محدّثة</h2>', false)
        ->assertSee('<strong>بيانات الحساب</strong>', false)
        ->assertSee('<li>الاسم</li>', false)
        ->assertSee('href="https://example.com/contact"', false)
        ->assertDontSee('البيانات التي تستخدمها المنصة');

    $audit = AdminAuditLog::query()->where('action', 'settings.privacy-policy.updated')->firstOrFail();
    expect($audit->actor_id)->toBe($admin->id)
        ->and($audit->before_values['privacy_policy'])->toBe($original->privacy_policy)
        ->and($audit->after_values['privacy_policy'])->toBe($content);
});

test('the privacy policy can be saved before any site settings exist', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->put(route('admin.privacy-policy.update'), ['content' => 'سياسة الخصوصية الأولى.'])
        ->assertRedirect(route('admin.privacy-policy.edit'));

    expect(SiteSetting::query()->where('key', SiteSetting::SITE_KEY)->firstOrFail()->privacy_policy)
        ->toBe('سياسة الخصوصية الأولى.');
});

test('privacy policy preview renders formatting without saving it', function () {
    $this->seed(PrivacyPolicySeeder::class);
    $setting = SiteSetting::query()->firstOrFail();
    $content = "## معاينة غير منشورة\n\nنص **عريض**.";

    $response = $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->postJson(route('admin.privacy-policy.preview'), ['content' => $content])
        ->assertSuccessful()
        ->assertHeader('Cache-Control', 'no-store, private');

    expect($response->json('html'))->toBe(app(MarkdownRenderer::class)->render($content)->toHtml())
        ->and($setting->fresh()->privacy_policy)->toBe($setting->privacy_policy)
        ->and(AdminAuditLog::query()->where('action', 'settings.privacy-policy.updated')->count())->toBe(0);
});

test('guests and non administrators cannot edit or preview the privacy policy', function (?UserRole $role) {
    $this->seed(PrivacyPolicySeeder::class);
    $original = SiteSetting::query()->firstOrFail()->privacy_policy;

    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    foreach ([
        ['GET', 'admin.privacy-policy.edit'],
        ['PUT', 'admin.privacy-policy.update'],
        ['POST', 'admin.privacy-policy.preview'],
    ] as [$method, $route]) {
        $response = $this->call($method, route($route), ['content' => 'تعديل غير مسموح.']);
        if ($role === null) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }

    expect(SiteSetting::query()->firstOrFail()->privacy_policy)->toBe($original);
})->with(['guest' => null, 'teacher' => UserRole::Teacher, 'user' => UserRole::User]);

test('policy saves and previews reject invalid or visually empty content', function (mixed $content) {
    $this->seed(PrivacyPolicySeeder::class);
    $original = SiteSetting::query()->firstOrFail()->privacy_policy;
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->putJson(route('admin.privacy-policy.update'), ['content' => $content])
        ->assertUnprocessable()->assertJsonValidationErrors('content');
    $this->postJson(route('admin.privacy-policy.preview'), ['content' => $content])
        ->assertUnprocessable()->assertJsonValidationErrors('content');
    expect(SiteSetting::query()->firstOrFail()->privacy_policy)->toBe($original);
})->with([
    'missing' => null,
    'whitespace' => '  ',
    'array' => [['invalid']],
    'too long' => str_repeat('ن', 50001),
    'html without text' => '<script>alert(1)</script>',
    'invisible characters' => "\u{200B}\u{00A0}",
]);

test('policy rendering removes executable HTML and unsafe links', function (string $unsafe) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $content = "## محتوى آمن\n\n".$unsafe;
    $this->put(route('admin.privacy-policy.update'), ['content' => $content])->assertRedirect();
    $preview = $this->postJson(route('admin.privacy-policy.preview'), ['content' => $content])->assertSuccessful();
    $html = $preview->json('html');

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    expect($xpath->query('//script | //iframe | //object | //svg | //*[@onerror or @onload or @onclick]'))->toHaveCount(0);
    foreach ($xpath->query('//@href | //@src') as $attribute) {
        expect(strtolower($attribute->value))->not->toStartWith('javascript:')
            ->not->toStartWith('data:')->not->toStartWith('vbscript:');
    }
    $this->get(route('privacy-policy'))->assertSuccessful()->assertSee($html, false);
    $this->get(route('admin.privacy-policy.edit'))->assertSuccessful()->assertSee(e($content), false);
})->with([
    '<script>alert(1)</script>',
    '<img src=x onerror=alert(1)><svg onload=alert(1)></svg>',
    '[رابط](javascript:alert%281%29)',
    '[رابط](jav&#x61;script:alert%281%29)',
    '[رابط](data:text/html;base64,PHNjcmlwdD4=)',
    '<iframe src="https://example.com"></iframe>',
]);

test('the privacy policy seeder preserves existing content dates and footer links', function () {
    $setting = SiteSetting::factory()->create();
    $footerLinks = $setting->footer_links;
    $this->seed(PrivacyPolicySeeder::class);
    $setting->refresh();
    expect($setting->privacy_policy)->not->toBeEmpty()->and($setting->footer_links)->toBe($footerLinks);

    $setting->update(['privacy_policy' => 'نص خاص بالأدمن.']);
    $before = $setting->fresh()->toArray();
    $this->travel(1)->days();
    $this->seed(PrivacyPolicySeeder::class);
    expect($setting->fresh()->toArray())->toBe($before)->and(SiteSetting::query()->count())->toBe(1);
    $this->travelBack();
});

test('footer edits and unchanged saves do not change the policy publication date', function () {
    $this->seed(PrivacyPolicySeeder::class);
    $setting = SiteSetting::query()->firstOrFail();
    $publishedAt = $setting->privacy_policy_updated_at->toDateTimeString();
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $this->travel(1)->days();

    $this->put(route('admin.settings.footer-links.update'), ['footer_links' => []])->assertRedirect();
    $this->put(route('admin.privacy-policy.update'), ['content' => $setting->privacy_policy])->assertRedirect();
    expect($setting->fresh()->privacy_policy_updated_at->toDateTimeString())->toBe($publishedAt)
        ->and(AdminAuditLog::query()->where('action', 'settings.privacy-policy.updated')->count())->toBe(0);

    $this->put(route('admin.privacy-policy.update'), ['content' => 'سياسة محدّثة بتاريخ جديد.'])->assertRedirect();
    expect($setting->fresh()->privacy_policy_updated_at->toDateTimeString())->not->toBe($publishedAt);
    $this->travelBack();
});

test('policy validation errors keep the editor content after redirect', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->from(route('admin.privacy-policy.edit'))->followingRedirects()
        ->put(route('admin.privacy-policy.update'), ['content' => '<script>alert(1)</script>'])
        ->assertSuccessful()->assertSee('يرجى إدخال نص واضح لسياسة الخصوصية.')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});
