<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelTable;
use App\Services\Panel\UserManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private readonly UserManagement $management) {}

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.users.index', [
            'users' => PanelTable::page(User::query()
                ->with(['roles' => fn ($query) => $query->where('guard_name', 'web')])
                ->orderBy('id'), ['full_name', 'mobile_no', 'email'], ['status' => 'status_id']),
            'statuses' => $this->management->statuses(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.users.form', [
            'user' => new User,
            'roles' => $this->webRoles(), 'staffShops' => Vendor::whereNull('parent_id')->orderBy('company_name')->get(['id', 'company_name']),
            'statuses' => $this->management->statuses(),
            'currentRole' => 'User',
            'currentStatusId' => $this->management->statuses()->firstWhere('code', 'active')?->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->management->validateUser($request, null);
        $role = Role::findByName($data['role'], 'web');

        $this->management->store($data, $role);

        return redirect()->route('dash.users.index')->with('status', $this->management->isArabic()
            ? 'تم إنشاء المستخدم بنجاح.'
            : 'User created successfully.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeAdmin($request);

        $user->load(['roles' => fn ($query) => $query->where('guard_name', 'web')]);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->webRoles(), 'staffShops' => Vendor::whereNull('parent_id')->orderBy('company_name')->get(['id', 'company_name']),
            'statuses' => $this->management->statuses(),
            'currentRole' => $user->roles->first()?->name,
            'currentStatusId' => $user->status_id,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->management->validateUser($request, $user);

        // Self-demotion is blocked server-side so an admin cannot lock themselves out.
        if ($user->is($request->user('web')) && $data['role'] !== 'Admin') {
            throw ValidationException::withMessages([
                'role' => [$this->management->isArabic()
                    ? 'لا يمكنك تغيير دور حسابك الحالي.'
                    : 'You cannot change the role of your own account.'],
            ]);
        }

        $role = Role::findByName($data['role'], 'web');

        $this->management->update($user, $data, $role);

        return redirect()->route('dash.users.index')->with('status', $this->management->isArabic()
            ? 'تم تحديث المستخدم بنجاح.'
            : 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        abort_if($user->is($request->user('web')), 403, 'You cannot delete your own account.');

        $this->management->destroy($user);

        return redirect()->route('dash.users.index')->with('status', $this->management->isArabic()
            ? 'تم حذف المستخدم بنجاح.'
            : 'User deleted successfully.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }

    /**
     * @return array<int, string>
     */
    private function webRoles(): array
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }
}
