<?php

use App\Enums\General\UserRole;
use App\Models\SmartBoardSession;
use App\Models\User;
use Illuminate\Support\Facades\File;

test('the smart board opens for guests with classroom widgets and full board drawing controls', function () {
    $response = $this->get(route('tools.smart-board'));
    $response->assertSuccessful()->assertSee('data-smart-board', false)
        ->assertSee('id="smartBoardStage"', false)->assertSee('id="presentationModeBtn"', false)
        ->assertSee('id="onboardingDialog"', false)->assertDontSee('data-view-endpoint', false)
        ->assertSee('id="smartBoardDrawingCanvas"', false)
        ->assertSee('id="smartBoardDrawingToolbar"', false)
        ->assertSee('id="smartBoardDock"', false)
        ->assertSee('id="smartBoardDockTools"', false)
        ->assertSee('id="toggleBoardDockBtn"', false)
        ->assertSee('id="smartBoardMoreBtn"', false)
        ->assertSee('id="smartBoardMoreMenu"', false)
        ->assertSee('aria-label="أدوات السبورة غير الظاهرة"', false)
        ->assertSee('تظهر هنا الأدوات غير الموجودة في الشريط حاليًا')
        ->assertSee('id="newBoardBtn"', false)
        ->assertSee('id="clearBoardBtn"', false)
        ->assertSee('id="boardBackgroundImageInput"', false)
        ->assertSee('id="boardBackgroundImagePreview" alt="معاينة صورة الخلفية" hidden', false)
        ->assertSee('id="boardBackgroundImageEmpty"', false)
        ->assertSee('id="boardBackgroundImageChoice"', false)
        ->assertSee('id="boardBackgroundColor"', false)
        ->assertSee('aria-label="اختيار لون مخصص"', false)
        ->assertSee('id="boardAppearanceAdvanced"', false)
        ->assertSee('<summary>', false)
        ->assertSee('خيارات متقدمة')
        ->assertSee('id="boardBackgroundSize"', false)
        ->assertSee('id="boardBackgroundOverlay"', false)
        ->assertSee('من جهازك')
        ->assertDontSee('ارفع صورة لتظهر هنا')
        ->assertDontSee('<legend>صورة من جهازك</legend>', false)
        ->assertDontSee('id="boardShowGrid"', false)
        ->assertDontSee('شبكة إرشادية')
        ->assertDontSee('قالب بداية')
        ->assertDontSee('data-board-template', false)
        ->assertSee('value="image-school-supplies"', false)
        ->assertSee('value="image-learning-journey"', false)
        ->assertSee('value="image-creativity"', false)
        ->assertSee('value="image-science"', false)
        ->assertSee('images/smart-board/backgrounds/board-bg-img1.png', false)
        ->assertSee('images/smart-board/backgrounds/board-bg-img2.png', false)
        ->assertSee('images/smart-board/backgrounds/board-bg-img3.png', false)
        ->assertSee('images/smart-board/backgrounds/board-bg-img4.png', false)
        ->assertDontSee('images/smart-board/backgrounds/mountains.svg', false)
        ->assertSee('value="custom-image"', false)
        ->assertSee('aria-controls="smartBoardDockTools"', false)
        ->assertSee('aria-expanded="true"', false)
        ->assertSeeInOrder([
            'id="boardAppearanceBtn"',
            'data-board-mode="move"',
            'data-board-mode="draw"',
            'id="smartBoardMoreMenu"',
        ], false)
        ->assertDontSee('data-widget-type="drawing"', false);

    expect(substr_count($response->getContent(), 'id="boardAppearanceBtn"'))->toBe(1);

    foreach ([
        'text', 'clock', 'calendar', 'timer', 'stopwatch', 'traffic-light', 'scoreboard',
        'dice', 'randomizer', 'groups', 'image', 'embed', 'qr', 'poll',
    ] as $type) {
        $response->assertSee("data-add-widget data-widget-type=\"{$type}\"", false);
    }
    $response->assertDontSee('data-widget-type="work-mode"', false);
    expect($response->viewData('smartBoardConfig'))->toMatchArray(['authenticated' => false, 'verified' => false]);
    expect($response->viewData('smartBoardConfig')['routes'])
        ->not->toHaveKey('savedLists')
        ->toMatchArray(['classrooms' => null, 'classroomRoster' => null]);
    $response->assertSee('id="importClassroomBtn"', false)
        ->assertSee('id="exitPresentationBtn"', false)
        ->assertSee('id="boardFitBtn"', false)
        ->assertSee('id="boardZoomInBtn"', false)
        ->assertSee('id="boardEmptyState"', false)
        ->assertDontSee('استيراد قائمة محفوظة')
        ->assertDontSee('data-classroom-search', false);
});

test('teachers and administrators can import their classrooms into the board', function (UserRole $role) {
    $teacher = User::factory()->create(['role' => $role]);
    $response = $this->actingAs($teacher)->get(route('tools.smart-board'));
    $response->assertSuccessful()
        ->assertSee('data-classroom-search', false)
        ->assertSee('data-classroom-preview', false)
        ->assertSee('data-classroom-confirm disabled', false)
        ->assertSee('name="classroom_activity" value="groups"', false)
        ->assertDontSee('saved-wheels');

    expect($response->viewData('smartBoardConfig')['routes'])->toMatchArray([
        'classrooms' => route('teacher.classrooms.index'),
        'classroomRoster' => route('teacher.classrooms.roster', ['classroom' => '__CLASSROOM__']),
    ]);

    if (getenv('BOARD_BROWSER_FIXTURES')) {
        File::ensureDirectoryExists(storage_path('framework/testing/smart-board'));
        File::put(storage_path('framework/testing/smart-board/teacher.html'), $response->getContent());
    }
})->with([UserRole::Teacher, UserRole::Admin]);

test('student accounts do not receive classroom import endpoints', function () {
    $student = User::factory()->studentAccount()->create();
    $response = $this->actingAs($student)->get(route('tools.smart-board'));
    $response->assertSuccessful()->assertDontSee('data-classroom-search', false);
    expect($response->viewData('smartBoardConfig')['routes'])
        ->toMatchArray(['classrooms' => null, 'classroomRoster' => null]);
});

test('the home page promotes the smart board', function () {
    $this->get(route('home'))->assertSuccessful()
        ->assertSee('data-tool-card="smart-board"', false)->assertSee(route('tools.smart-board'), false);
});

test('students may open the poll page without an account', function () {
    $session = SmartBoardSession::factory()->create();
    $this->get(route('smart-board.join', $session))->assertSuccessful()
        ->assertSee('data-smart-board-join', false)
        ->assertSee('data-response-endpoint=', false)
        ->assertDontSee('data-endpoint=', false)
        ->assertSee($session->public_code);
});
