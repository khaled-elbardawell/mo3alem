<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Admin\StoreFaqRequest;
use App\Http\Requests\Admin\UpdateFaqRequest;
use App\Models\Faq;
use App\Services\Admin\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private AdminAuditService $audit) {}

    public function index(): View
    {
        $faqs = Faq::query()->ordered()->paginate(config('admin.pagination.default'));

        return view('admin.faqs.index', compact('faqs'));
    }

    public function create(): View
    {
        return view('admin.faqs.form', [
            'faq' => new Faq([
                'sort_order' => min((Faq::query()->max('sort_order') ?? 0) + 1, 10000),
            ]),
        ]);
    }

    public function store(StoreFaqRequest $request): RedirectResponse
    {
        $faq = Faq::query()->create($request->validated());
        $this->audit->record($request, 'faq.created', $faq, null, $faq->toArray());

        return redirect()->route('admin.faqs.index')->with('status', 'تمت إضافة السؤال.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.form', compact('faq'));
    }

    public function update(UpdateFaqRequest $request, Faq $faq): RedirectResponse
    {
        $before = $faq->toArray();
        $faq->update($request->validated());
        $this->audit->record($request, 'faq.updated', $faq, $before, $faq->fresh()->toArray());

        return redirect()->route('admin.faqs.index')->with('status', 'تم تحديث السؤال.');
    }

    public function destroy(Request $request, Faq $faq): RedirectResponse
    {
        $before = $faq->toArray();
        $faq->delete();
        $this->audit->record($request, 'faq.deleted', $faq, $before);

        return redirect()->route('admin.faqs.index')->with('status', 'تم حذف السؤال.');
    }
}
