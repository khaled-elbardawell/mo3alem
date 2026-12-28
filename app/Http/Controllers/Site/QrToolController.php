<?php

namespace App\Http\Controllers\Site;

use App\Enums\General\QrCodeMode;
use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Http\Resources\Teacher\QrCodeResource;
use App\Models\QrCode;
use App\Models\QrTemplate;
use App\Services\Site\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QrToolController extends Controller
{
    public function __invoke(
        Request $request,
        SeoManager $seoManager,
    ): View {
        $loadedQrCode = null;

        if ($request->filled('qr') && $request->user()) {
            $loadedQrCode = QrCode::query()->findOrFail($request->integer('qr'));
            Gate::authorize('view', $loadedQrCode);
            $loadedQrCode->forceFill(['last_opened_at' => now()])->save();
        }

        $seo = $seoManager->forPage(SeoPage::Qr);
        $templates = QrTemplate::query()->active()->ordered()->get();
        $savedTemplateKey = data_get($loadedQrCode?->design, 'frame');

        if ($savedTemplateKey && $savedTemplateKey !== 'none' && ! $templates->contains('key', $savedTemplateKey)) {
            $savedTemplate = QrTemplate::withTrashed()->where('key', $savedTemplateKey)->first();

            if ($savedTemplate) {
                $templates->push($savedTemplate);
            }
        }

        $qrConfig = [
            'authenticated' => (bool) $request->user(),
            'verified' => $request->user()?->hasVerifiedEmail() ?? false,
            'canSave' => Gate::allows('create', QrCode::class),
            'limits' => [
                'savedQrCodes' => (int) config('teacher.resource_limits.qr_codes', 5),
                'savedDynamicQrCodes' => (int) config('teacher.resource_limits.dynamic_qr_codes', 10),
            ],
            'usage' => [
                'savedQrCodes' => $request->user()?->qrCodes()->count() ?? 0,
                'savedDynamicQrCodes' => $request->user()?->qrCodes()->where('mode', QrCodeMode::Dynamic)->count() ?? 0,
            ],
            'savedQrCode' => $loadedQrCode
                ? QrCodeResource::make($loadedQrCode)->resolve($request)
                : null,
            'templates' => $templates->map->toToolConfig()->all(),
            'routes' => [
                'render' => route('tools.qr.render'),
                'metrics' => route('activity-metrics.store'),
                'store' => $request->user() ? route('qr-codes.store') : null,
                'updateBase' => $request->user() ? url('/qr-codes') : null,
                'login' => route('tools.qr.auth', 'login'),
                'register' => route('tools.qr.auth', 'register'),
                'dashboard' => $request->user() ? route('dashboard', ['section' => 'qr']) : null,
                'verification' => null,
            ],
            'csrfToken' => csrf_token(),
        ];

        return view('site.tools.qr', compact('seo', 'qrConfig'));
    }
}
