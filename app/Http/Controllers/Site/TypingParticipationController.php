<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Site\TypingAttemptRequest;
use App\Http\Requests\Site\TypingJoinRequest;
use App\Models\TypingAttempt;
use App\Models\TypingChallenge;
use App\Services\Site\TypingResultService;
use App\Services\Teacher\TypingChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TypingParticipationController extends Controller
{
    public function __construct(private TypingChallengeService $challenges, private TypingResultService $results) {}

    public function entry(): View
    {
        return view('site.tools.typing-join');
    }

    public function show(Request $request, TypingChallenge $typingChallenge): Response
    {
        $challenge = $this->available($typingChallenge);
        $roster = $challenge->participants()->orderBy('name_snapshot')->orderBy('id')->get(['id', 'name_snapshot']);
        $state = $this->results->studentState($request, $challenge);

        return response()->view('site.tools.typing-play', compact('challenge', 'roster', 'state'))->header('Cache-Control', 'no-store');
    }

    public function join(TypingJoinRequest $request, TypingChallenge $typingChallenge): JsonResponse
    {
        $challenge = $this->available($typingChallenge);
        $this->challenges->join($request, $challenge, $request->validated());
        if ($challenge->status === 'published' && (! $challenge->opens_at || $challenge->opens_at->lessThanOrEqualTo(now()))) {
            $this->results->start($request, $challenge);
        }

        return $this->state($request, $challenge);
    }

    public function start(Request $request, TypingChallenge $typingChallenge): JsonResponse
    {
        $challenge = $this->available($typingChallenge);
        $this->results->start($request, $challenge);

        return $this->state($request, $challenge);
    }

    public function complete(TypingAttemptRequest $request, TypingChallenge $typingChallenge, TypingAttempt $typingAttempt): JsonResponse
    {
        $challenge = $this->available($typingChallenge);
        $this->results->complete($request, $challenge, $typingAttempt, $request->validated('characters'));

        return $this->state($request, $challenge);
    }

    private function state(Request $request, TypingChallenge $challenge): JsonResponse
    {
        return response()->json(['data' => $this->results->studentState($request, $challenge)])->header('Cache-Control', 'no-store');
    }

    private function available(TypingChallenge $challenge): TypingChallenge
    {
        abort_unless($challenge->teacher?->isActive() && $challenge->teacher?->canUseTeacherWorkspace(), 404);

        return $this->challenges->synchronize($challenge);
    }
}
