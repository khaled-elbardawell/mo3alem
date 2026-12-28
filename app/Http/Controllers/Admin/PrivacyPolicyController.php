<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Admin\UpdatePrivacyPolicyRequest;
use App\Models\SiteSetting;
use App\Services\Admin\AdminAuditService;
use App\Services\General\MarkdownRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PrivacyPolicyController extends Controller
{
    public function __construct(private AdminAuditService $audit, private MarkdownRenderer $markdown) {}

    public function edit(): View
    {
        $setting = SiteSetting::query()->firstOrNew(['key' => SiteSetting::SITE_KEY]);

        return view('admin.settings.privacy-policy', compact('setting'));
    }

    public function update(UpdatePrivacyPolicyRequest $request): RedirectResponse
    {
        $setting = SiteSetting::query()->firstOrNew(['key' => SiteSetting::SITE_KEY]);
        $before = $setting->only(['privacy_policy', 'privacy_policy_updated_at']);
        $setting->fill(['privacy_policy' => $request->validated('content')]);

        if ($setting->isDirty('privacy_policy')) {
            $setting->privacy_policy_updated_at = now();
            $setting->save();
            $this->audit->record($request, 'settings.privacy-policy.updated', $setting, $before,
                $setting->only(['privacy_policy', 'privacy_policy_updated_at']));
        }

        return redirect()->route('admin.privacy-policy.edit')->with('status', 'تم حفظ سياسة الخصوصية بنجاح.');
    }

    public function preview(UpdatePrivacyPolicyRequest $request): JsonResponse
    {
        return response()->json([
            'html' => $this->markdown->render($request->validated('content'))->toHtml(),
        ])->header('Cache-Control', 'no-store');
    }
}
