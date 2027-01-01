<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\AdCampaign;
use App\Models\AdminAuditLog;
use App\Models\ApiClient;
use App\Models\CertificateTemplate;
use App\Models\DailyMetric;
use App\Models\Faq;
use App\Models\QrTemplate;
use App\Models\User;
use Database\Seeders\PrivacyPolicySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

test('non administrators cannot open the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('an administrator can render every administration screen', function () {
    $this->seed(PrivacyPolicySeeder::class);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $user = User::factory()->create();
    $campaign = AdCampaign::factory()->create();
    $qrTemplate = QrTemplate::factory()->create();
    $certificateTemplate = CertificateTemplate::factory()->create();
    $apiClient = ApiClient::factory()->create();

    $routes = [
        route('admin.dashboard'),
        route('admin.users.index'),
        route('admin.users.create'),
        route('admin.teachers.create'),
        route('admin.users.edit', $user),
        route('admin.ad-campaigns.index'),
        route('admin.ad-campaigns.create'),
        route('admin.ad-campaigns.edit', $campaign),
        route('admin.qr-templates.index'),
        route('admin.qr-templates.create'),
        route('admin.qr-templates.edit', $qrTemplate),
        route('admin.certificate-templates.index'),
        route('admin.certificate-templates.create'),
        route('admin.certificate-templates.edit', $certificateTemplate),
        route('admin.api-clients.index'),
        route('admin.api-clients.create'),
        route('admin.api-clients.edit', $apiClient),
        route('admin.analytics'),
        route('admin.faqs.index'),
        route('admin.faqs.create'),
        route('admin.faqs.edit', Faq::query()->firstOrFail()),
        route('admin.settings.edit'),
        route('admin.privacy-policy.edit'),
        route('admin.seo.edit'),
        route('admin.audit-logs'),
    ];

    $fixtures = [];

    foreach ($routes as $route) {
        $response = $this->actingAs($admin)->get($route)->assertSuccessful()
            ->assertSee('class="site-header ', false)
            ->assertSee('id="admin-content"', false)
            ->assertSee('data-admin-menu', false);
        $fixtures[parse_url($route, PHP_URL_PATH)] = $response->getContent();
    }

    if (getenv('ADMIN_BROWSER_FIXTURES')) {
        $fixtures['/'] = $this->get(route('home'))->assertSuccessful()->getContent();
        $fixtures['/dashboard'] = $this->get(route('dashboard'))->assertSuccessful()->getContent();
        $fixtures['/teacher/classrooms'] = $this->get(route('teacher.classrooms.index'))->assertSuccessful()->getContent();
        $fixtures['/faqs'] = $this->get(route('faqs.index'))->assertSuccessful()->getContent();
        $fixtures['/about'] = $this->get(route('about'))->assertSuccessful()->getContent();
        $fixtures['/privacy-policy'] = $this->get(route('privacy-policy'))->assertSuccessful()->getContent();
        File::ensureDirectoryExists(storage_path('framework/testing/admin-panel'));
        File::put(storage_path('framework/testing/admin-panel/pages.json'), json_encode($fixtures, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
});

test('an administrator may create an account without requiring email verification', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'مستخدم جديد',
            'email' => 'NEW.USER@EXAMPLE.COM',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'role' => UserRole::User->value,
            'status' => UserStatus::Active->value,
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'تم إنشاء الحساب بنجاح.');

    $user = User::query()->where('email', 'new.user@example.com')->firstOrFail();

    expect($user->name)->toBe('مستخدم جديد')
        ->and($user->role)->toBe(UserRole::User)
        ->and($user->status)->toBe(UserStatus::Active)
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('SecurePass123', $user->password))->toBeTrue()
        ->and(AdminAuditLog::query()->where('action', 'user.created')->where('subject_id', $user->id)->exists())->toBeTrue()
        ->and((int) DailyMetric::query()->whereDate('date', today())->value('registrations'))->toBe(1);
});

test('user creation validates unique emails password confirmation role and status', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $existingUser = User::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'حساب غير صالح',
            'email' => $existingUser->email,
            'password' => 'SecurePass123',
            'password_confirmation' => 'different-password',
            'role' => 'owner',
            'status' => 'disabled',
        ])
        ->assertRedirect(route('admin.users.create'))
        ->assertSessionHasErrors(['email', 'password', 'role', 'status']);
});

test('the admin header links back to the main site instead of the wheel', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('aria-label="معلم - الصفحة الرئيسية"', false)
        ->assertSee('href="'.route('home').'#tools"', false)
        ->assertSee('href="'.route('faqs.index').'"', false)
        ->assertSee('أقسام لوحة الإدارة')
        ->assertSee('href="#admin-content"', false)
        ->assertDontSee('العودة للعجلة');
});

test('the desktop admin sidebar scrolls when its content exceeds the viewport', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('h-[calc(100dvh-5rem)] overflow-y-auto', false);
});

test('an administrator may suspend a user and their sessions are ended and audited', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $user = User::factory()->create();

    DB::table(config('session.table', 'sessions'))->insert([
        'id' => 'user-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => UserRole::User->value,
            'status' => UserStatus::Suspended->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($user->fresh()->status)->toBe(UserStatus::Suspended)
        ->and(DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(AdminAuditLog::query()->where('action', 'user.updated')->exists())->toBeTrue();
});
