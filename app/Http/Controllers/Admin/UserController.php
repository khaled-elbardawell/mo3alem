<?php

namespace App\Http\Controllers\Admin;

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Http\Controllers\General\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use App\Services\Admin\AdminAuditService;
use App\Services\General\MetricService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $isAdminTab = $request->string('tab')->toString() === 'admins'
            || ($request->missing('tab') && $request->string('role')->toString() === UserRole::Admin->value);
        $tab = $isAdminTab ? 'admins' : 'teachers';
        $role = $tab === 'admins' ? UserRole::Admin : UserRole::Teacher;

        $users = User::withTrashed()
            ->withCount('classrooms')
            ->where('role', $role->value)
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%'));
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(config('admin.pagination.default'))
            ->withQueryString();

        return view('admin.users.index', compact('users', 'tab'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(
        UserStoreRequest $request,
        AdminAuditService $audit,
        MetricService $metrics,
    ): RedirectResponse {
        $user = User::query()->create($request->validated());

        $metrics->increment('registrations');
        $audit->record($request, 'user.created', $user, null, $user->toArray());

        return redirect()->route('admin.users.index', $this->indexParametersFor($user))
            ->with('status', 'تم إنشاء الحساب بنجاح.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(
        UserUpdateRequest $request,
        User $user,
        AdminAuditService $audit,
    ): RedirectResponse {
        $data = $request->validated();
        $passwordChanged = $request->filled('password');
        if (! $passwordChanged) {
            unset($data['password']);
        }

        if ($request->user()->is($user)
            && ($data['role'] !== UserRole::Admin->value || $data['status'] !== UserStatus::Active->value)) {
            throw ValidationException::withMessages([
                'status' => 'لا يمكنك إزالة صلاحيتك أو تعليق حسابك الحالي.',
            ]);
        }

        $before = $user->only(['name', 'email', 'role', 'status', 'email_verified_at']);
        $emailChanged = $user->email !== $data['email'];
        $wasSuspended = $user->status === UserStatus::Suspended;

        if ($passwordChanged || $emailChanged) {
            Password::broker()->deleteToken($user);
        }

        $user->fill($data);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($passwordChanged) {
            $user->forceFill([
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ]);
        }

        $user->save();

        if ($passwordChanged || (! $wasSuspended && $user->status === UserStatus::Suspended)) {
            $this->endSessions($user);
        }

        $audit->record($request, 'user.updated', $user, $before, $user->fresh()->toArray());

        return redirect()->route('admin.users.index', $this->indexParametersFor($user))
            ->with('status', 'تم تحديث الحساب.');
    }

    public function destroy(Request $request, User $user, AdminAuditService $audit): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'لا يمكنك حذف حسابك الحالي.');

        $before = $user->toArray();
        $this->endSessions($user);
        $user->delete();
        $audit->record($request, 'user.deleted', $user, $before);

        return back()->with('status', 'تم حذف المستخدم حذفًا آمنًا.');
    }

    public function restore(Request $request, User $user, AdminAuditService $audit): RedirectResponse
    {
        $user->restore();
        $audit->record($request, 'user.restored', $user, null, $user->fresh()->toArray());

        return back()->with('status', 'تمت استعادة المستخدم.');
    }

    private function endSessions(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
    }

    /** @return array{tab?: string} */
    private function indexParametersFor(User $user): array
    {
        return match ($user->role) {
            UserRole::Admin => ['tab' => 'admins'],
            UserRole::Teacher => ['tab' => 'teachers'],
            UserRole::User => [],
        };
    }
}
