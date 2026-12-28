<?php

namespace App\Http\Controllers\Site;

use App\Enums\Site\SeoPage;
use App\Http\Controllers\General\Controller;
use App\Http\Resources\Teacher\CertificateResource;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Classroom;
use App\Services\Site\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CertificateToolController extends Controller
{
    public function __invoke(
        Request $request,
        SeoManager $seoManager,
    ): View {
        $loadedCertificate = null;

        if ($request->filled('certificate') && $request->user()) {
            $loadedCertificate = Certificate::query()->findOrFail($request->integer('certificate'));
            Gate::authorize('view', $loadedCertificate);
            $loadedCertificate->forceFill(['last_opened_at' => now()])->save();
        }

        $seo = $seoManager->forPage(SeoPage::Certificates);
        $templates = CertificateTemplate::query()->active()->ordered()->get();
        $savedTemplateKey = $loadedCertificate?->template_key;

        if ($savedTemplateKey && $savedTemplateKey !== 'custom' && ! $templates->contains('key', $savedTemplateKey)) {
            $savedTemplate = CertificateTemplate::withTrashed()->where('key', $savedTemplateKey)->first();

            if ($savedTemplate) {
                $templates->push($savedTemplate);
            }
        }

        $canImportClassroom = $request->user()?->can('viewAny', Classroom::class) ?? false;
        $certificateConfig = [
            'draftScope' => $request->user()?->id ?? 'guest',
            'authenticated' => (bool) $request->user(),
            'verified' => $request->user()?->hasVerifiedEmail() ?? false,
            'canSave' => Gate::allows('create', Certificate::class),
            'limits' => [
                'savedCertificates' => (int) config('teacher.resource_limits.certificates', 5),
            ],
            'usage' => [
                'savedCertificates' => $request->user()?->certificates()->count() ?? 0,
            ],
            'savedCertificate' => $loadedCertificate
                ? CertificateResource::make($loadedCertificate)->resolve($request)
                : null,
            'templates' => $templates->map->toToolConfig()->all(),
            'routes' => [
                'metrics' => route('activity-metrics.store'),
                'store' => $request->user() ? route('certificates.store') : null,
                'updateBase' => $request->user() ? url('/certificates') : null,
                'login' => route('tools.certificates.auth', 'login'),
                'register' => route('tools.certificates.auth', 'register'),
                'dashboard' => $request->user() ? route('dashboard', ['section' => 'certificates']) : null,
                'verification' => null,
                'classrooms' => $canImportClassroom ? route('teacher.classrooms.index') : null,
                'classroomRoster' => $canImportClassroom ? route('teacher.classrooms.roster', ['classroom' => '__CLASSROOM__']) : null,
            ],
            'csrfToken' => csrf_token(),
        ];

        return view('site.tools.certificates', compact('seo', 'certificateConfig'));
    }
}
