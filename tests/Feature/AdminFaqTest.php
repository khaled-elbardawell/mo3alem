<?php

use App\Enums\General\UserRole;
use App\Models\AdminAuditLog;
use App\Models\Faq;
use App\Models\User;
use Database\Seeders\FaqSeeder;

test('administrators can open FAQ management and its forms', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $faq = Faq::query()->ordered()->firstOrFail();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('href="'.route('admin.faqs.index').'"', false);
    $this->get(route('admin.faqs.index'))->assertSuccessful()
        ->assertSee($faq->question)
        ->assertSee('href="'.route('admin.faqs.create').'"', false)
        ->assertSee('href="'.route('admin.faqs.edit', $faq).'"', false)
        ->assertSee('data-confirm=', false);
    $this->get(route('admin.faqs.create'))->assertSuccessful()
        ->assertSee('name="question"', false)
        ->assertSee('name="answer"', false)
        ->assertViewHas('faq', fn (Faq $newFaq): bool => $newFaq->sort_order === 15 && $newFaq->is_active);
    $this->get(route('admin.faqs.edit', $faq))->assertSuccessful()
        ->assertSee($faq->question)
        ->assertSee($faq->answer);
});

test('administrators can create update hide publish and delete FAQs', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $data = [
        'question' => 'كيف أبدأ باستخدام أدوات معلم الجديدة؟',
        'answer' => 'اختر الأداة التي تحتاجها من الصفحة الرئيسية.',
        'sort_order' => 0,
        'is_active' => '1',
    ];

    $this->actingAs($admin)->post(route('admin.faqs.store'), $data)
        ->assertRedirect(route('admin.faqs.index'))->assertSessionHas('status');
    $faq = Faq::query()->where('question', $data['question'])->firstOrFail();
    $this->get(route('faqs.index'))->assertSuccessful()->assertSee($data['question'])->assertSee($data['answer']);

    $updated = [...$data, 'question' => 'كيف أعود إلى أعمالي المحفوظة؟', 'answer' => "افتح لوحة المعلم.\nاختر قسم أعمالك.", 'sort_order' => 25];
    $this->put(route('admin.faqs.update', $faq), $updated)->assertRedirect(route('admin.faqs.index'));
    expect($faq->fresh())->question->toBe($updated['question'])->answer->toBe($updated['answer'])->sort_order->toBe(25);
    $this->get(route('faqs.index'))->assertSee($updated['question'])->assertSee($updated['answer'])->assertDontSee($data['question']);

    $this->put(route('admin.faqs.update', $faq), [...$updated, 'is_active' => '0'])->assertRedirect();
    $this->get(route('faqs.index'))->assertDontSee($updated['question'])->assertDontSee($updated['answer']);
    $this->put(route('admin.faqs.update', $faq), $updated)->assertRedirect();
    $this->get(route('faqs.index'))->assertSee($updated['question']);

    $this->delete(route('admin.faqs.destroy', $faq))->assertRedirect(route('admin.faqs.index'));
    $this->assertModelMissing($faq);
    $this->get(route('faqs.index'))->assertDontSee($updated['question']);
    $this->get(route('admin.faqs.edit', $faq))->assertNotFound();

    $logs = AdminAuditLog::query()->where('subject_type', Faq::class)->where('subject_id', $faq->id)->orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe(['faq.created', 'faq.updated', 'faq.updated', 'faq.updated', 'faq.deleted'])
        ->and($logs->first()->actor_id)->toBe($admin->id)
        ->and($logs[1]->before_values['question'])->toBe($data['question'])
        ->and($logs[1]->after_values['question'])->toBe($updated['question'])
        ->and($logs->last()->before_values['answer'])->toBe($updated['answer']);
});

test('FAQ administration is unavailable to guests and non administrators', function (?UserRole $role) {
    $faq = Faq::factory()->create();
    $before = $faq->fresh()->toArray();
    $count = Faq::query()->count();

    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    foreach ([
        ['GET', route('admin.faqs.index')],
        ['GET', route('admin.faqs.create')],
        ['GET', route('admin.faqs.edit', $faq)],
        ['POST', route('admin.faqs.store')],
        ['PUT', route('admin.faqs.update', $faq)],
        ['PATCH', route('admin.faqs.update', $faq)],
        ['DELETE', route('admin.faqs.destroy', $faq)],
    ] as [$method, $url]) {
        $response = $this->call($method, $url, [
            'question' => 'Unauthorized question', 'answer' => 'Unauthorized answer', 'sort_order' => 1, 'is_active' => 1,
        ]);

        if ($role === null) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }

    expect(Faq::query()->count())->toBe($count)
        ->and($faq->fresh()->toArray())->toBe($before)
        ->and(AdminAuditLog::query()->where('subject_type', Faq::class)->count())->toBe(0);
})->with(['guest' => null, 'teacher' => UserRole::Teacher, 'user' => UserRole::User]);

test('FAQ input is validated before creating or updating a record', function (string $field, mixed $invalid) {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $faq = Faq::factory()->create();
    $before = $faq->fresh()->toArray();
    $count = Faq::query()->count();
    $payload = [...$faq->only(['question', 'answer', 'sort_order', 'is_active']), $field => $invalid];

    $this->from(route('admin.faqs.create'))->post(route('admin.faqs.store'), $payload)
        ->assertRedirect(route('admin.faqs.create'))->assertSessionHasErrors($field);
    $this->from(route('admin.faqs.edit', $faq))->put(route('admin.faqs.update', $faq), $payload)
        ->assertRedirect(route('admin.faqs.edit', $faq))->assertSessionHasErrors($field);

    expect(Faq::query()->count())->toBe($count)->and($faq->fresh()->toArray())->toBe($before)
        ->and(AdminAuditLog::query()->where('subject_type', Faq::class)->count())->toBe(0);
})->with([
    'empty question' => ['question', '   '],
    'non string question' => ['question', ['question']],
    'long question' => ['question', str_repeat('س', 256)],
    'empty answer' => ['answer', ''],
    'non string answer' => ['answer', ['answer']],
    'long answer' => ['answer', str_repeat('ج', 10001)],
    'missing order' => ['sort_order', null],
    'negative order' => ['sort_order', -1],
    'fractional order' => ['sort_order', 1.5],
    'large order' => ['sort_order', 10001],
    'missing visibility' => ['is_active', null],
    'invalid visibility' => ['is_active', 'visible'],
]);

test('FAQ form retains submitted values after validation fails', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->followingRedirects()->from(route('admin.faqs.create'))->post(route('admin.faqs.store'), [
        'question' => 'سؤال يحتاج إجابة', 'answer' => '', 'sort_order' => 7, 'is_active' => '0',
    ])->assertSuccessful()
        ->assertSee('يرجى إدخال الإجابة.')
        ->assertSee('value="سؤال يحتاج إجابة"', false)
        ->assertSee('value="7"', false)
        ->assertDontSee('value="1" checked', false);
});

test('the FAQ page shows only published FAQs in a stable order', function () {
    Faq::query()->delete();
    $later = Faq::factory()->create(['sort_order' => 20]);
    $first = Faq::factory()->create(['sort_order' => 10]);
    $tie = Faq::factory()->create(['sort_order' => 10]);
    $hidden = Faq::factory()->hidden()->create(['sort_order' => 0]);

    $response = $this->get(route('faqs.index'))->assertSuccessful()
        ->assertSeeInOrder([$first->question, $tie->question, $later->question])
        ->assertDontSee($hidden->question)->assertDontSee($hidden->answer);
    expect($response->viewData('faqs')->pluck('question')->all())->toBe([$first->question, $tie->question, $later->question]);
});

test('FAQ text is escaped on the FAQ page and administration pages', function () {
    $faq = Faq::factory()->create(['question' => '<script>alert("question")</script>', 'answer' => '<img src=x onerror=alert("answer")>']);
    $this->get(route('faqs.index'))->assertSee($faq->question)->assertSee($faq->answer)
        ->assertDontSee($faq->question, false)->assertDontSee($faq->answer, false);

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    foreach (['admin.faqs.index', 'admin.faqs.edit'] as $route) {
        $this->get(route($route, $route === 'admin.faqs.edit' ? $faq : []))
            ->assertSuccessful()->assertDontSee($faq->question, false)->assertDontSee($faq->answer, false);
    }
});

test('deleting all FAQs leaves an empty state without restoring the original questions', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $originalQuestion = Faq::query()->firstOrFail()->question;
    $this->actingAs($admin);

    foreach (Faq::all() as $faq) {
        $this->delete(route('admin.faqs.destroy', $faq))->assertRedirect();
    }

    $this->get(route('admin.faqs.index'))->assertSee('لا توجد أسئلة شائعة بعد.');
    $this->get(route('faqs.index'))->assertSuccessful()->assertSee('id="faq"', false)
        ->assertSee('لا توجد أسئلة شائعة حاليًا.')->assertDontSee($originalQuestion)
        ->assertViewHas('faqs', fn ($faqs): bool => $faqs->isEmpty());
    expect(Faq::query()->count())->toBe(0);
});

test('the optional FAQ seeder preserves existing content and can initialize an empty database', function () {
    $defaults = Faq::query()->ordered()->get(['question', 'answer', 'sort_order', 'is_active'])->toArray();
    expect($defaults)->toHaveCount(14);
    $faq = Faq::query()->firstOrFail();
    $faq->update(['question' => 'سؤال عدّله الأدمن']);
    $this->seed(FaqSeeder::class);
    expect($faq->fresh()->question)->toBe('سؤال عدّله الأدمن')->and(Faq::query()->count())->toBe(14);

    Faq::query()->delete();
    $this->seed(FaqSeeder::class);
    expect(Faq::query()->ordered()->get(['question', 'answer', 'sort_order', 'is_active'])->toArray())->toBe($defaults);
});
