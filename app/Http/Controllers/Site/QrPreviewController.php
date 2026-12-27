<?php

namespace App\Http\Controllers\Site;

use App\Enums\General\QrCodeMode;
use App\Enums\General\QrContentType;
use App\Http\Controllers\General\Controller;
use App\Http\Requests\Site\RenderQrCodeRequest;
use App\Models\QrCode;
use App\Services\General\QrCodeRenderer;
use App\Services\General\QrContentResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class QrPreviewController extends Controller
{
    public function __invoke(
        RenderQrCodeRequest $request,
        QrContentResolver $contentResolver,
        QrCodeRenderer $renderer,
    ): JsonResponse {
        $data = $request->validated();
        $mode = QrCodeMode::from($data['mode']);
        $qrCode = null;

        if ($mode === QrCodeMode::Dynamic) {
            $qrCode = QrCode::query()->findOrFail($data['qr_code_id'] ?? null);
            Gate::authorize('view', $qrCode);
        }

        $content = $contentResolver->resolve(
            $mode,
            QrContentType::from($data['content_type']),
            $data['payload'],
            $qrCode,
        );

        return response()->json([
            'svg' => $renderer->render($content, $data['design']),
        ])->header('Cache-Control', 'no-store');
    }
}
