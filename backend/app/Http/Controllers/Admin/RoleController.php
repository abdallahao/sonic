<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    // Seeded web-guard roles are referenced by panel gates and must never be renamed or removed.
    private const BUILTIN_ROLES = ['Admin', 'Vendor', 'User', 'Driver', 'VendorStaff'];

    // Admin-only access permission; only the Admin role may hold it.
    private const ADMIN_PERMISSION = 'admin.access';

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.roles.index', [
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->with(['permissions' => fn ($query) => $query->where('guard_name', 'web')->orderBy('name')])
                ->orderBy('id')
                ->get(),
            'builtinRoles' => self::BUILTIN_ROLES,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.roles.form', [
            'role' => new Role(['guard_name' => 'web']),
            'permissions' => $this->webPermissions(),
            'currentPermissions' => [],
            'builtinRoles' => self::BUILTIN_ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validateRole($request, null);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('dash.roles.index')->with('status', $this->isArabic()
            ? 'تم إنشاء الدور بنجاح.'
            : 'Role created successfully.');
    }

    public function edit(Request $request, Role $role): View
    {
        $this->authorizeAdmin($request);
        $this->ensureWebRole($role);

        return view('admin.roles.form', [
            'role' => $role,
            'permissions' => $this->webPermissions(),
            'currentPermissions' => $role->permissions()
                ->where('guard_name', 'web')
                ->pluck('name')
                ->all(),
            'builtinRoles' => self::BUILTIN_ROLES,
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $this->ensureWebRole($role);

        // Built-in roles keep their route-critical names; only custom roles may be renamed.
        $isBuiltin = in_array($role->name, self::BUILTIN_ROLES, true);
        $data = $this->validateRole($request, $role, $isBuiltin);
        $permissions = $data['permissions'] ?? [];

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($permissions);

        return redirect()->route('dash.roles.index')->with('status', $this->isArabic()
            ? 'تم تحديث الدور بنجاح.'
            : 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $this->ensureWebRole($role);

        abort_if(in_array($role->name, self::BUILTIN_ROLES, true), 403, 'Built-in roles cannot be deleted.');

        $role->delete();

        return redirect()->route('dash.roles.index')->with('status', $this->isArabic()
            ? 'تم حذف الدور بنجاح.'
            : 'Role deleted successfully.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }

    private function ensureWebRole(Role $role): void
    {
        abort_unless($role->guard_name === 'web', 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRole(Request $request, ?Role $role, bool $isBuiltin = false): array
    {
        $roleId = $role?->id;

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\p{L}\p{N}][\p{L}\p{N}\s_-]*$/u',
                Rule::unique('um_roles', 'name')
                    ->where(fn ($query) => $query->where('guard_name', 'web'))
                    ->ignore($roleId),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'string',
                Rule::exists('um_permissions', 'name')
                    ->where(fn ($query) => $query->where('guard_name', 'web')),
            ],
        ], $this->validationMessages());

        $name = $data['name'];
        $permissions = $data['permissions'] ?? [];

        // Check renames first so built-in protection reports the name field.
        if ($isBuiltin && $role !== null && $name !== $role->name) {
            throw ValidationException::withMessages([
                'name' => [$this->isArabic()
                    ? 'لا يمكن إعادة تسمية الدور المدمج.'
                    : 'Built-in roles cannot be renamed.'],
            ]);
        }

        // Reserved names stay bound to built-in roles on create and on custom renames.
        if (! $isBuiltin && in_array($name, self::BUILTIN_ROLES, true)) {
            throw ValidationException::withMessages([
                'name' => [$this->isArabic()
                    ? 'هذا الاسم محجوز لدور مدمج.'
                    : 'This name is reserved for a built-in role.'],
            ]);
        }

        if ($name === 'VendorStaff' && array_intersect($permissions, ['admin.access', 'vendor.access', 'driver.access'])) {
            throw ValidationException::withMessages([
                'permissions' => $this->isArabic()
                    ? 'مدخل البيانات لا يملك صلاحيات الإدارة أو التاجر أو السائق.'
                    : 'Data entry staff cannot be granted admin, vendor or driver access.',
            ]);
        }

        // admin.access stays exclusive: Admin must keep it, other roles must not receive it.
        if ($name !== 'Admin' && in_array(self::ADMIN_PERMISSION, $permissions, true)) {
            throw ValidationException::withMessages([
                'permissions' => [$this->isArabic()
                    ? 'صلاحية admin.access محصورة بدور المدير.'
                    : 'The admin.access permission is reserved for the Admin role.'],
            ]);
        }

        if ($name === 'Admin' && ! in_array(self::ADMIN_PERMISSION, $permissions, true)) {
            throw ValidationException::withMessages([
                'permissions' => [$this->isArabic()
                    ? 'يجب أن يحتفظ دور المدير بصلاحية admin.access.'
                    : 'The Admin role must keep the admin.access permission.'],
            ]);
        }

        return $data;
    }

    /**
     * @return Collection<int, Permission>
     */
    private function webPermissions(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();
    }

    private function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        if ($this->isArabic()) {
            return [
                'name.required' => 'اسم الدور مطلوب.',
                'name.string' => 'اسم الدور غير صالح.',
                'name.max' => 'اسم الدور طويل جداً.',
                'name.regex' => 'اسم الدور يجب أن يبدأ بحرف أو رقم ويحتوي فقط على أحرف وأرقام ومسافات أو _ أو -.',
                'name.unique' => 'اسم الدور مستخدم بالفعل.',
                'permissions.array' => 'قائمة الصلاحيات غير صالحة.',
                'permissions.*.string' => 'الصلاحية المحددة غير صالحة.',
                'permissions.*.exists' => 'إحدى الصلاحيات المحددة غير موجودة.',
            ];
        }

        return [
            'name.required' => 'The role name is required.',
            'name.string' => 'The role name is invalid.',
            'name.max' => 'The role name is too long.',
            'name.regex' => 'Role name must start with a letter or number and contain only letters, numbers, spaces, underscores, or hyphens.',
            'name.unique' => 'The role name has already been taken.',
            'permissions.array' => 'The permissions list is invalid.',
            'permissions.*.string' => 'The selected permission is invalid.',
            'permissions.*.exists' => 'One of the selected permissions does not exist.',
        ];
    }
}
