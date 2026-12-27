<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Teacher\StoreTypingChallengeRequest;
use App\Http\Requests\Teacher\TypingChallengeActionRequest;
use App\Models\Student;
use App\Models\TypingAttempt;
use App\Models\TypingChallenge;
use App\Models\TypingParticipant;
use App\Services\General\QrCodeRenderer;
use App\Services\Site\TypingResultService;
use App\Services\Teacher\TypingChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TypingChallengeController extends Controller
{
    public function __construct(private TypingChallengeService $challenges, private TypingResultService $results) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TypingChallenge::class);
        $challenges = TypingChallenge::where('teacher_id', $request->user()->id)->withCount('participants')
            ->when($request->filled('search'), fn ($query) => $query->where('title', 'like', '%'.$request->string('search')->trim().'%'))
            ->latest()->paginate(12)->withQueryString();
        foreach ($challenges as $challenge) {
            $challenge->setAttribute('status', $this->challenges->synchronize($challenge)->status);
        }

        return view('teacher.typing.index', compact('challenges'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', TypingChallenge::class);
        $classrooms = $request->user()->classrooms()->withCount('students')->orderBy('name')->get();
        $courses = ['ar' => $this->challenges->course('ar'), 'en' => $this->challenges->course('en')];

        return view('teacher.typing.create', compact('classrooms', 'courses'));
    }

    public function store(StoreTypingChallengeRequest $request): RedirectResponse
    {
        $challenge = $this->challenges->create($request->user(), $request->validated());

        return redirect()->route('teacher.typing.show', $challenge)->with('status', 'تم إنشاء التحدّي. شارك الرابط مع طلابك.');
    }

    public function show(TypingChallenge $typingChallenge, QrCodeRenderer $renderer): View
    {
        Gate::authorize('view', $typingChallenge);
        $challenge = $this->challenges->synchronize($typingChallenge);
        $rows = $this->results->standings($challenge);
        $qr = $renderer->render(route('typing.play.show', $challenge->public_code), ['style' => 'square', 'background_color' => '#ffffff', 'foreground_color' => '#5b21b6', 'eye_color' => '#5b21b6']);

        return view('teacher.typing.show', compact('challenge', 'rows', 'qr'));
    }

    public function close(TypingChallengeActionRequest $request, TypingChallenge $typingChallenge): RedirectResponse
    {
        $this->challenges->close($typingChallenge);

        return back()->with('status', 'أُغلق التحدّي وحُفظت النتائج.');
    }

    public function rotate(TypingChallengeActionRequest $request, TypingChallenge $typingChallenge, TypingParticipant $typingParticipant): RedirectResponse
    {
        $this->challenges->rotate($typingChallenge, $typingParticipant);

        return back()->with('status', 'أُصدرت كلمة مرور جديدة وأُبطلت السابقة.');
    }

    public function cards(TypingChallenge $typingChallenge): Response
    {
        Gate::authorize('update', $typingChallenge);
        abort_unless($typingChallenge->access_mode === 'password', 404);
        $challenge = $typingChallenge->load('participants');

        return response()->view('teacher.typing.cards', compact('challenge'))->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function export(TypingChallenge $typingChallenge): StreamedResponse
    {
        Gate::authorize('update', $typingChallenge);
        abort_unless($typingChallenge->access_mode === 'password', 404);
        $participants = $typingChallenge->participants()->orderBy('name_snapshot')->orderBy('id')->get();
        $link = route('typing.play.show', $typingChallenge->public_code);

        return response()->streamDownload(function () use ($participants, $link): void {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet()->setTitle('الطلاب')->setRightToLeft(true);
                $rows = [['رقم الطالب', 'اسم الطالب', 'كلمة المرور', 'رابط التحدّي']];
                foreach ($participants as $participant) {
                    $rows[] = [(string) $participant->id, $participant->name_snapshot, $participant->access_code, $link];
                }
                foreach ($rows as $index => $row) {
                    foreach ($row as $column => $value) {
                        $sheet->setCellValueExplicit([$column + 1, $index + 1], $value, DataType::TYPE_STRING);
                    }
                }
                $sheet->getStyle('A1:D1')->getFont()->setBold(true);
                $sheet->freezePane('A2');
                foreach (['A', 'B', 'C', 'D'] as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'typing-students-'.$typingChallenge->id.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function student(Request $request, Student $student): View
    {
        Gate::authorize('viewAny', TypingChallenge::class);
        abort_unless($student->teacher_id === $request->user()->id, 403);
        $attempts = TypingAttempt::whereHas('participant', fn ($query) => $query->where('student_id', $student->id)->whereHas('challenge', fn ($query) => $query->where('teacher_id', $request->user()->id)))
            ->with('participant.challenge')->latest()->paginate(30);

        return view('teacher.typing.student', compact('student', 'attempts'));
    }
}
