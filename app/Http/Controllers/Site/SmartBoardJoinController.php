<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\General\Controller;
use App\Models\SmartBoardSession;
use App\Services\Site\SmartBoardSessionService;
use Illuminate\View\View;

class SmartBoardJoinController extends Controller
{
    public function __invoke(
        SmartBoardSession $smartBoardSession,
        SmartBoardSessionService $service,
    ): View {
        $sessionData = $service->publicPayload($smartBoardSession);

        return view('site.smart-board-join', compact('smartBoardSession', 'sessionData'));
    }
}
