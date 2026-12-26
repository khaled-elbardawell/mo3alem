<?php

use App\AdCampaignStatus;
use App\AdPlacement;
use App\Models\AdCampaign;
use App\Models\Competition;
use App\Models\SavedWheel;
use App\Models\User;

test('guests start in the focused wheel and can request a saved classroom', function () {
    $this->get(route('tools.wheel'))
        ->assertSuccessful()
        ->assertSee('id="recallClassroomBtn"', false)
        ->assertSee('id="guestClassroomDialog"', false)
        ->assertSee('id="mobileNamesBtn"', false)
        ->assertSee('id="emptyStageNamesBtn"', false)
        ->assertSee('id="wheelMoreMenu"', false)
        ->assertSee('id="wheelEditor"', false)
        ->assertDontSee('data-mode="guest"', false)
        ->assertDontSee('data-mode="save"', false)
        ->assertDontSee('كيف تعمل العجلة؟')
        ->assertDontSee('استخدم وضع الحفظ إذا كنت تستخدم العجلة باستمرار')
        ->assertDontSee('class="site-header', false)
        ->assertDontSee('class="site-footer', false)
        ->assertDontSee('data-view-endpoint', false)
        ->assertDontSee('id="savedWheelsBrowser"', false)
        ->assertDontSee('id="createSavedWheelDialog"', false)
        ->assertDontSee('id="loadSavedWheelDialog"', false);
});

test('wheel focus screen omits eligible campaign placements', function () {
    $campaign = AdCampaign::factory()->create([
        'placement' => AdPlacement::Top,
        'status' => AdCampaignStatus::Active,
    ]);

    $this->get(route('tools.wheel'))
        ->assertSuccessful()
        ->assertDontSee(route('ads.click', $campaign), false)
        ->assertDontSee('data-view-endpoint', false);
});

test('authenticated teachers work directly in the wheel and manage classes in the drawer', function () {
    $user = User::factory()->create();
    $response = $this->actingAs($user)->get(route('tools.wheel'))->assertSuccessful();
    $response->assertSee('id="teacherWorkspaceDialog"', false)
        ->assertSee('id="recallClassroomBtn"', false)
        ->assertSee('id="saveCurrentSessionBtn"', false)
        ->assertSee('id="openSavedWorksBtn"', false)
        ->assertSee('data-workspace-panel="classes"', false)
        ->assertSee('data-workspace-panel="works"', false)
        ->assertSee('id="competitionsBrowser"', false)
        ->assertSee('id="createCompetitionBtn"', false)
        ->assertSee('استدعاء صف')
        ->assertSee('id="wheelEditor"', false)
        ->assertDontSee('id="savedWheelsBrowser"', false)
        ->assertDontSee('id="saveWorkspaceTabs"', false)
        ->assertDontSee('id="createSavedWheelDialog"', false);

    if (getenv('WHEEL_BROWSER_FIXTURES')) {
        Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('framework/testing/wheel'));
        file_put_contents(storage_path('framework/testing/wheel/teacher.html'), $response->getContent());
    }
});

test('opening a competition exposes its participant snapshot and round history', function () {
    $user = User::factory()->create();
    $competition = Competition::factory()->for($user)->create([
        'names' => ['أحمد', 'سارة'],
        'names_count' => 2,
        'results' => [[
            'round' => 1,
            'name' => 'سارة',
            'date' => now()->toISOString(),
            'position' => 2,
        ]],
        'results_count' => 1,
    ]);

    $response = $this->actingAs($user)->get(route('tools.wheel', [
        'competition' => $competition->id,
    ]));

    $response
        ->assertSuccessful()
        ->assertSee('id="backToWorkspaceLabel"', false)
        ->assertSee('id="activeWorkspaceHint"', false);

    expect($response->viewData('wheelConfig')['competition'])
        ->toMatchArray([
            'id' => $competition->id,
            'names' => ['أحمد', 'سارة'],
            'results_count' => 1,
        ])
        ->and($response->viewData('wheelConfig')['competition']['results'][0]['round'])
        ->toBe(1);

    if (getenv('WHEEL_BROWSER_FIXTURES')) {
        Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('framework/testing/wheel'));
        file_put_contents(storage_path('framework/testing/wheel/competition.html'), $response->getContent());
    }
});

test('a legacy saved list link still exposes its names during migration', function () {
    $user = User::factory()->create();
    $wheel = SavedWheel::factory()->for($user)->create([
        'names' => ['First', 'Second'],
        'names_count' => 2,
    ]);
    $response = $this->actingAs($user)->get(route('tools.wheel', ['wheel' => $wheel->id]));
    $response->assertSuccessful()->assertSee('id="wheelEditor"', false)
        ->assertDontSee('id="savedWheelsBrowser"', false);
    expect($response->viewData('wheelConfig')['savedWheel'])
        ->toMatchArray(['id' => $wheel->id, 'names' => ['First', 'Second']]);
});

test('the wheel page includes an accessible progress loader for file imports', function () {
    $response = $this->get(route('tools.wheel'));

    $response
        ->assertSuccessful()
        ->assertSeeInOrder([
            'id="dataPage"',
            'id="addNameBtn"',
            'id="importTrigger"',
            'id="virtualList"',
        ], false)
        ->assertSee('الأسماء (0)')
        ->assertDontSee('id="emptyAddNameBtn"', false)
        ->assertDontSee('id="emptyImportNamesBtn"', false)
        ->assertSee('id="importLoader"', false)
        ->assertSee('id="importProgressBar"', false)
        ->assertSee('aria-live="assertive"', false);

    $script = file_get_contents(resource_path('js/wheel/index.js'));

    expect($script)
        ->toContain('importTrigger?.addEventListener("click", () => importInput.click())')
        ->not->toContain('emptyAddNameBtn')
        ->not->toContain('emptyImportNamesBtn');
});

test('mobile navigation exposes names and results while settings use accessible tabs', function () {
    $this->get(route('tools.wheel'))->assertSuccessful()
        ->assertSee('data-mobile-view="wheel"', false)
        ->assertSee('id="mobileNamesBtn" aria-pressed="false" aria-controls="namesPanel"', false)
        ->assertSee('data-wheel-view="wheel" aria-pressed="true"', false)
        ->assertSee('data-wheel-view="results" aria-pressed="false"', false)
        ->assertSee('id="namesPanel"', false)
        ->assertSee('id="showResultsBtn"', false)
        ->assertSee('aria-controls="resultsPage" data-side-tab="results"', false)
        ->assertSee('aria-controls="spinSettingsPage" tabindex="-1" data-side-tab="settings"', false);

    $script = file_get_contents(resource_path('js/wheel/index.js'));
    expect($script)->toContain('selectMobileView(button.dataset.wheelView)')
        ->toContain('setupButtonGroupKeyboard(sideTabButtons, (button) => selectSideTab(button.dataset.sideTab))')
        ->toContain('switchTab("results")')
        ->not->toContain('resultsPage.scrollIntoView');
});

test('guest saving explains local drafts before offering account sign in', function () {
    $this->get(route('tools.wheel'))->assertSuccessful()
        ->assertSee('id="guestSaveBtn"', false)
        ->assertSee('id="guestSaveDialog"', false)
        ->assertSee('مسودة على جهازك')
        ->assertSee('تسجيل الدخول للحفظ')
        ->assertSee('متابعة بدون حساب');
});

test('teachers without verified email can use the wheel and see how to enable saving', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('tools.wheel'))->assertSuccessful()
        ->assertSee('فعّل بريدك لحفظ المسابقات')
        ->assertSee(route('verification.notice'), false)
        ->assertSee('id="saveCurrentSessionBtn" disabled', false)
        ->assertSee('id="quickNameInput"', false)
        ->assertDontSee('id="guestSaveDialog"', false);
});

test('names may be pasted from spreadsheets into the names list', function () {
    $response = $this->get(route('tools.wheel'));

    $response
        ->assertSuccessful()
        ->assertSeeInOrder([
            'id="addNameBtn"',
            'id="pasteNamesBtn"',
            'id="importTrigger"',
            'id="virtualList"',
        ], false)
        ->assertSee('id="pasteNamesDialog"', false)
        ->assertSee('id="pasteNamesInput"', false)
        ->assertSee('id="pasteNamesPreview"', false)
        ->assertSee('name="paste_names_mode" value="append" checked', false)
        ->assertSee('name="paste_names_mode" value="replace"', false)
        ->assertSee('aria-describedby="namesPasteHint" tabindex="0"', false)
        ->assertSee('لصق أسماء');

    $script = file_get_contents(resource_path('js/wheel/index.js'));

    expect($script)
        ->toContain('parseNamesText(pasteNamesInput?.value, availableSlots, existingNames)')
        ->toContain('selection.acceptedNames.concat(names)')
        ->toContain('virtualList.addEventListener("paste", (event) => {')
        ->toContain('event.clipboardData?.getData("text/plain")')
        ->toContain('openPasteNamesDialog(pastedText)')
        ->toContain('pasteNamesDialog.showModal()');
});

test('wheel controls use move terminology', function () {
    $template = file_get_contents(resource_path('views/public/tools/wheel.blade.php'));
    $script = file_get_contents(resource_path('js/wheel/index.js'));
    $moveWheelLabel = "\u{062D}\u{0631}\u{0643} \u{0627}\u{0644}\u{0639}\u{062C}\u{0644}\u{0629}";
    $spinWheelLabel = "\u{0644}\u{0641} \u{0627}\u{0644}\u{0639}\u{062C}\u{0644}\u{0629}";
    $automaticSpinLabel = "\u{0644}\u{0641} \u{062A}\u{0644}\u{0642}\u{0627}\u{0626}\u{064A}";
    $spinningLabel = "\u{062C}\u{0627}\u{0631}\u{064A} \u{0627}\u{0644}\u{0644}\u{0641}";

    expect($template)
        ->toContain($moveWheelLabel)
        ->not->toContain($spinWheelLabel)
        ->not->toContain($automaticSpinLabel);

    expect($script)
        ->toContain($moveWheelLabel)
        ->not->toContain($spinWheelLabel)
        ->not->toContain($spinningLabel);
});

test('automatic wheel movement delay is configurable', function () {
    $response = $this->get(route('tools.wheel'));

    $response
        ->assertSuccessful()
        ->assertSeeInOrder([
            'id="autoSpin"',
            'id="autoSpinDelay"',
            'type="number"',
            'min="1"',
            'max="60"',
            'value="5"',
        ], false);

    $script = file_get_contents(resource_path('js/wheel/index.js'));

    expect($script)
        ->toContain('getAutoSpinDelayMilliseconds()')
        ->toContain('return delaySeconds * 1000;')
        ->toContain('if (autoSpin.checked) setAutoSpin(true);')
        ->not->toContain('}, 5000);');
});

test('celebration sound uses the public asset path', function () {
    $script = file_get_contents(resource_path('js/wheel/index.js'));

    expect(file_exists(public_path('assets/voice.m4a')))->toBeTrue()
        ->and($script)
        ->toContain('new Audio("/assets/voice.m4a")')
        ->not->toContain('new Audio("./assets/voice.m4a")');
});

test('celebration records the result whether the winner stays or leaves the wheel', function () {
    $response = $this->get(route('tools.wheel'));

    $response
        ->assertSuccessful()
        ->assertSee('id="celebrationPrompt"', false)
        ->assertSee('id="removeCelebrationWinnerBtn"', false)
        ->assertSee('حذف الفائز')
        ->assertSee('id="keepCelebrationWinnerBtn"', false)
        ->assertSee('إبقاء الفائز');

    $script = file_get_contents(resource_path('js/wheel/index.js'));
    $spinFunction = substr(
        $script,
        strpos($script, 'function spinWheel()'),
        strpos($script, 'function addWinner(') - strpos($script, 'function spinWheel()'),
    );
    $removeWinnerDecisionFunction = substr(
        $script,
        strpos($script, 'function removeCelebrationWinner()'),
        strpos($script, 'function keepCelebrationWinner()') - strpos($script, 'function removeCelebrationWinner()'),
    );
    $keepWinnerDecisionFunction = substr(
        $script,
        strpos($script, 'function keepCelebrationWinner()'),
        strpos($script, 'function launchConfetti()') - strpos($script, 'function keepCelebrationWinner()'),
    );

    expect($script)
        ->toContain('showCelebration(winner, selectedIndex);')
        ->toContain('if (autoExclude?.checked)')
        ->toContain('function removeCelebrationWinner()')
        ->toContain('addWinner(winnerDecision.name, winnerDecision.nameNumber);')
        ->toContain('function keepCelebrationWinner()')
        ->not->toContain('celebrationTimer = setTimeout')
        ->and($spinFunction)
        ->toContain('addWinner(winner, selectedIndex + 1);')
        ->and($removeWinnerDecisionFunction)
        ->toContain('addWinner(winnerDecision.name, winnerDecision.nameNumber);')
        ->toContain('removeWinnerFromNames(winnerDecision.selectedIndex, winnerDecision.name);')
        ->and($keepWinnerDecisionFunction)
        ->toContain('addWinner(winnerDecision.name, winnerDecision.nameNumber);')
        ->not->toContain('removeWinnerFromNames(');
});

test('wheel dashboard exposes three persistent areas and inline classroom selection', function () {
    $this->get(route('tools.wheel'))->assertSuccessful()
        ->assertSee('id="toolbarFullscreenBtn"', false)
        ->assertSee('id="toolbarSoundBtn"', false)
        ->assertSee('data-toolbar-divider', false)
        ->assertSeeInOrder(['class="app-shell', 'class="wheel-stage', 'id="namesPanel"', 'id="resultsPage"'], false)
        ->assertSee('id="quickNameInput"', false)
        ->assertSee('id="namesSearch"', false)
        ->assertSee('id="autoExclude"', false)
        ->assertSee('id="soundEnabled"', false)
        ->assertSee('id="spinDuration"', false)
        ->assertSee('id="exportResultsBtn"', false);

    $user = User::factory()->create();

    $this->actingAs($user)->get(route('tools.wheel'))->assertSuccessful()
        ->assertSee('id="classroomSelect"', false)
        ->assertSee('id="savedCompetitionsDetails"', false);
});

test('the client enforces the agreed list and autosave safeguards', function () {
    $script = file_get_contents(resource_path('js/wheel/index.js'));

    expect($script)
        ->toContain('const maximumSavedWheels = Number(wheelConfig.limits?.savedWheels) || 5;')
        ->toContain('const maximumNames = Number(wheelConfig.limits?.namesPerSavedWheel) || 2000;')
        ->toContain('if (savedWheelLimitReached())')
        ->toContain('window.setTimeout(() => saveCurrentWheel(), 2000)')
        ->toContain('let saveInFlightPromise = null;')
        ->toContain('getSavedListSnapshot() !== lastSavedSnapshot')
        ->toContain('savedWheelsSearchTimer = window.setTimeout(() => loadSavedWheels({ reset: true }), 300)')
        ->toContain('competitionsSearchTimer = window.setTimeout(() => loadCompetitions({ reset: true }), 300)')
        ->toContain('function normalizeNames(inputNames, limit = maximumNames)')
        ->toContain('return uniqueNames(inputNames, limit);')
        ->toContain('names: normalizeNames(names)')
        ->toContain('...(isCompetition ? { results: serializeResults() } : {})');
});

test('the management drawer exposes class and competition events without navigation', function () {
    $wheel = file_get_contents(resource_path('js/wheel/index.js'));
    $drawer = file_get_contents(resource_path('js/common/teacher-workspace.js'));
    expect($wheel)->toContain('const saved = await flushAutosave();')
        ->toContain('workspace:classroom-selected')
        ->toContain('workspace:works-opened')
        ->and($drawer)->toContain('dialog.showModal()')
        ->toContain('dialog.addEventListener("close", () => lastOpener?.focus())')
        ->toContain('workspace:classroom-selected');
});

test('pressing enter confirms name list and competition inputs', function () {
    $script = file_get_contents(resource_path('js/wheel/index.js'));

    expect($script)
        ->toContain('nameInput.addEventListener("keydown", (event) => {')
        ->toContain('if (!confirmAddName.disabled) confirmAddName.click();')
        ->toContain('savedWheelTitle?.addEventListener("keydown", (event) => {')
        ->toContain('if (!confirmCreateSavedWheelBtn?.disabled) confirmCreateSavedWheelBtn?.click();')
        ->toContain('[competitionTitle, competitionNewListTitle].filter(Boolean).forEach((input) => {')
        ->toContain('if (!confirmCreateCompetitionBtn?.disabled) confirmCreateCompetitionBtn?.click();')
        ->toContain('event.isComposing || event.keyCode === 229');
});

test('the competition flow snapshots the selected classroom or current names', function () {
    $script = file_get_contents(resource_path('js/wheel/index.js'));
    expect($script)->toContain('round: Number.isFinite(winner.round)')
        ->toContain('selectedClassroomId ? { classroom_id: selectedClassroomId } : { names }')
        ->toContain('selectedClassroomId = classroom.id;')
        ->toContain('hydrateState({ names: classroomNames, results: [] });');
});

test('shared styles use the hand cursor for interactive controls', function () {
    $styles = file_get_contents(resource_path('css/app.css'));

    expect($styles)
        ->toContain('a[href]:not([aria-disabled="true"])')
        ->toContain('button:not(:disabled)')
        ->toContain('[role="button"]:not([aria-disabled="true"])')
        ->toContain('cursor: pointer;')
        ->toContain('cursor: not-allowed;');
});
