<?php

use App\Enums\General\UserRole;
use App\Enums\Site\AdCampaignStatus;
use App\Enums\Site\AdPlacement;
use App\Models\AdCampaign;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

test('the certificate tool presents templates upload editing preview and print controls', function () {
    $response = $this->get(route('tools.certificates'))
        ->assertSuccessful()
        ->assertSee('id="certificateCanvas"', false)
        ->assertSee('id="certificateBackgroundInput"', false)
        ->assertSee('accept="image/png,image/jpeg,image/webp"', false)
        ->assertDontSee('image/svg+xml', false)
        ->assertSee('id="certificateRibbon"', false)
        ->assertSee('id="certificateRibbonScroller"', false)
        ->assertSee('id="certificateEditorShell"', false)
        ->assertSee('id="certificateEditorRail"', false)
        ->assertSee('id="certificateTemplatesPanel"', false)
        ->assertSee('id="certificateLayersPanel"', false)
        ->assertSee('data-certificate-sidebar-panel="templates"', false)
        ->assertSee('data-certificate-sidebar-panel="properties"', false)
        ->assertSee('data-certificate-sidebar-panel="layers"', false)
        ->assertSee('id="certificateTextControls"', false)
        ->assertSee('id="createNewCertificateLink"', false)
        ->assertSee('شهاداتي')
        ->assertDontSee('> الخصائص</a>', false)
        ->assertSee('id="addCertificateTextBtn"', false)
        ->assertSee('id="certificateLayersList"', false)
        ->assertSee('id="certificatePropertiesForm"', false)
        ->assertSee('<option value="RB">RB</option>', false)
        ->assertDontSee('id="certificateLayerUpBtn"', false)
        ->assertDontSee('id="certificateLayerDownBtn"', false)
        ->assertSee('id="certificateCanvasToolbar"', false)
        ->assertSee('data-certificate-history-controls', false)
        ->assertSee('id="certificateUndoBtn"', false)
        ->assertSee('aria-label="تراجع"', false)
        ->assertSee('id="certificateRedoBtn"', false)
        ->assertSee('aria-label="إعادة"', false)
        ->assertSee('id="saveCertificateBtn"', false)
        ->assertSee('id="saveCertificateButtonLabel"', false)
        ->assertSee('id="renameCertificateTitleBtn"', false)
        ->assertSee('id="printCertificateBtn"', false)
        ->assertSee('id="certificateFullscreenBtn"', false)
        ->assertSee('id="certificatePreviewDialog"', false)
        ->assertSee('id="certificateRecipientsPanel"', false)
        ->assertSee('data-certificate-sidebar-tab="recipients"', false)
        ->assertSee('aria-label="شريط أداة الشهادات"', false)
        ->assertSee('aria-label="العودة إلى الرئيسية"', false)
        ->assertDontSee('id="guestCertificateSaveCard"', false)
        ->assertDontSee('data-tool-page-header', false)
        ->assertDontSee('id="backToTopBtn"', false)
        ->assertDontSee('<footer', false);

    collect(range(1, 10))->each(function (int $templateNumber) use ($response): void {
        $response
            ->assertSee('data-certificate-template="b'.$templateNumber.'"', false)
            ->assertSee(asset("assets/certificate-templates/b{$templateNumber}.jpg"), false);

        expect(public_path("assets/certificate-templates/b{$templateNumber}.jpg"))->toBeFile();
    });

    $response->assertDontSee('data-certificate-template="b11"', false);

    expect($response->viewData('certificateConfig')['templates'])
        ->each(fn ($template) => $template
            ->width->toBe(1123)
            ->height->toBe(794));
});

test('the focused certificate tool excludes all advertisement placements and tracking', function () {
    $campaigns = collect(AdPlacement::cases())->mapWithKeys(fn (AdPlacement $placement): array => [
        $placement->value => AdCampaign::factory()->create([
            'placement' => $placement,
            'status' => AdCampaignStatus::Active,
        ]),
    ]);

    $response = $this->get(route('tools.certificates'))
        ->assertSuccessful()
        ->assertDontSee('aria-label="إعلان', false);

    $campaigns->each(fn (AdCampaign $campaign) => $response
        ->assertDontSee('href="'.$campaign->target_url.'"', false)
        ->assertDontSee(route('ads.click', $campaign), false)
        ->assertDontSee(route('ads.impression', $campaign), false)
        ->assertDontSee(Storage::disk('public')->url($campaign->image_path), false));

    expect($response->original->getData())->not->toHaveKey('campaigns');
});

test('a saved certificate can be reopened in the editor only by its owner', function () {
    $user = User::factory()->create();
    $intruder = User::factory()->create();
    $design = Certificate::factory()->make()->design;
    $design['student_name'] = 'سارة أحمد';
    $design['elements'][0]['text'] = '{{student_name}}';
    $design['elements'][0]['font_family'] = 'RB';
    $certificate = Certificate::factory()->for($user)->create(['title' => 'شهادة العلوم المحفوظة', 'design' => $design]);

    $response = $this->actingAs($user)->get(route('tools.certificates', ['certificate' => $certificate]));

    $response->assertSuccessful()
        ->assertSee('شهاداتي')
        ->assertSee(route('dashboard', ['section' => 'certificates']), false);
    expect($response->viewData('certificateConfig')['savedCertificate'])
        ->toMatchArray([
            'id' => $certificate->id,
            'title' => 'شهادة العلوم المحفوظة',
            'template_key' => 'b6',
        ])
        ->and($response->viewData('certificateConfig')['limits']['savedCertificates'])->toBe(5)
        ->and($response->viewData('certificateConfig')['usage']['savedCertificates'])->toBe(1);

    if (getenv('CERTIFICATE_BROWSER_FIXTURES')) {
        File::ensureDirectoryExists(storage_path('framework/testing/certificates'));
        File::put(storage_path('framework/testing/certificates/saved.html'), $response->getContent());
    }

    $this->actingAs($intruder)
        ->get(route('tools.certificates', ['certificate' => $certificate]))
        ->assertForbidden();
});

test('the certificate account handoff preserves the intended editor destination', function () {
    $this->get(route('tools.certificates.auth', 'register'))
        ->assertRedirect(route('register'));

    expect(session('url.intended'))->toBe(route('tools.certificates'));
});

test('the dashboard includes a searchable certificates section', function () {
    $user = User::factory()->create();
    $certificate = Certificate::factory()->for($user)->create(['title' => 'شهادة درس الكسور']);

    $this->actingAs($user)
        ->get(route('dashboard', ['section' => 'certificates', 'search' => 'الكسور']))
        ->assertSuccessful()
        ->assertSee('شهاداتي')
        ->assertSee('شهادة درس الكسور')
        ->assertSee(route('tools.certificates', ['certificate' => $certificate]), false);
});

test('the certificate client supports draft handoff manipulation and printable export', function () {
    $script = file_get_contents(resource_path('js/certificate-tool.js'));

    $styles = file_get_contents(resource_path('css/app.css'));

    expect($script)
        ->toContain('muallem-certificate-draft-v1')
        ->toContain('pendingSave')
        ->toContain('localStorage.setItem')
        ->toContain('startElementPointerOperation')
        ->toContain('showSidebarPanel("properties"')
        ->toContain('showSidebarPanel("recipients"')
        ->toContain('data-certificate-sidebar-panel')
        ->toContain('usesCommandKey && event.key.toLowerCase() === "z"')
        ->toContain('usesCommandKey && event.key.toLowerCase() === "y"')
        ->toContain('event.key === "Delete"')
        ->toContain('studioRoot.requestFullscreen()')
        ->toContain('resizeElement')
        ->toContain('renderOutputCanvas')
        ->toContain('downloadCertificatePngBtn')
        ->toContain('printWindow.print()')
        ->toContain('certificate_generate')
        ->toContain('if (certificateLimitReached())')
        ->toContain('syncCertificateTitleUi')
        ->toContain('renameButton.addEventListener("click", openSaveFlow)')
        ->toContain('saveButtonLabel.textContent = isSavedCertificate ? "تعديل" : "حفظ"')
        ->toContain('workingTitle.textContent = title')
        ->toContain('ensureDesignFontsLoaded')
        ->toContain('document.fonts.load')
        ->not->toContain('defaultText({ text: "شهادة تقدير"')
        ->and($styles)
        ->toContain('font-family: "RB"')
        ->toContain('../fonts/rb/RB-Regular.ttf')
        ->toContain('../fonts/rb/RB-Bold.ttf');
});

test('selected certificate text exposes contextual lock copy and delete actions', function () {
    $script = file_get_contents(resource_path('js/certificate-tool.js'));
    $styles = file_get_contents(resource_path('css/app.css'));

    expect($script)
        ->toContain('certificate-element-actions')
        ->toContain('data-certificate-element-action')
        ->toContain('data-certificate-actions-for')
        ->toContain('--certificate-actions-scale')
        ->toContain('toggleElementLock')
        ->toContain('نسخ العنصر')
        ->not->toContain('هل تريد حذف هذا العنصر النصي؟')
        ->and($styles)
        ->toContain('.certificate-element-actions.is-visible')
        ->toContain('.certificate-element-action.is-danger:hover')
        ->toContain('.certificate-element-action:focus-visible');
});

test('the public hub footer and sitemap link to the certificate tool', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(route('tools.certificates'), false);

    $this->app->instance('env', 'production');

    $this->get(route('sitemap'))
        ->assertSuccessful()
        ->assertSee(e(route('tools.certificates')), false);
});

test('certificate recipients support guests and classroom import for teachers and administrators', function () {
    $guest = $this->get(route('tools.certificates'))->assertSuccessful()
        ->assertSee('id="certificateStudentName"', false)
        ->assertSee('id="certificateNamesDialog"', false)
        ->assertSee('id="certificateExportDialog"', false)
        ->assertSee('id="certificateCancelExportBtn"', false)
        ->assertSee('id="certificatePreviewStudent"', false)
        ->assertSee('id="downloadCertificatePdfBtn"', false)
        ->assertDontSee('data-classroom-search', false);

    expect($guest->viewData('certificateConfig')['routes'])
        ->toMatchArray(['classrooms' => null, 'classroomRoster' => null]);

    $teacher = User::factory()->create();
    $response = $this->actingAs($teacher)->get(route('tools.certificates'))
        ->assertSuccessful()
        ->assertSee('data-classroom-search', false)
        ->assertSee('data-classroom-confirm disabled', false);

    expect($response->viewData('certificateConfig')['routes'])->toMatchArray([
        'classrooms' => route('teacher.classrooms.index'),
        'classroomRoster' => route('teacher.classrooms.roster', ['classroom' => '__CLASSROOM__']),
    ])->and($response->viewData('certificateConfig')['draftScope'])->toBe($teacher->id);

    if (getenv('CERTIFICATE_BROWSER_FIXTURES')) {
        File::ensureDirectoryExists(storage_path('framework/testing/certificates'));
        File::put(storage_path('framework/testing/certificates/teacher.html'), $response->getContent());
    }

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->get(route('tools.certificates'))->assertSuccessful()->assertSee('data-classroom-search', false);

    $studentResponse = $this->actingAs(User::factory()->studentAccount()->create())
        ->get(route('tools.certificates'))->assertSuccessful()->assertDontSee('data-classroom-search', false);
    expect($studentResponse->viewData('certificateConfig')['routes'])
        ->toMatchArray(['classrooms' => null, 'classroomRoster' => null]);
});
