<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Site\StoreSmartBoardPollResponseRequest;
use App\Models\SmartBoardSession;
use App\Services\Site\SmartBoardSessionService;
use Illuminate\Http\JsonResponse;

class SmartBoardPollResponseController extends Controller
{
    public function __invoke(
        StoreSmartBoardPollResponseRequest $request,
        SmartBoardSession $smartBoardSession,
        SmartBoardSessionService $service,
    ): JsonResponse {
        $service->respond($smartBoardSession, $request->validated());

        return response()->json([
            'message' => 'تم تسجيل إجابتك.',
            'data' => $service->publicPayload($smartBoardSession->refresh()),
        ]);
    }
}
