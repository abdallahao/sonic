<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\PermissionManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function __construct(private readonly PermissionManagement $management) {}

    // Seeded access permissions are referenced by panel role gates and must keep their names.
    private const BUILTIN_PERMISSIONS = ['admin.access', 'vendor.access', 'user.access', 'driver.access'];

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $groups = $this->management->groupTree();
        $groupNames = [];
        foreach ($groups as $row) {
            $groupNames[$row['group']->id] = $row['group'];
        }

        return view('admin.permissions.index', [
            'permissions' => Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(),
            'groups' => $groups,
            'groupNames' => $groupNames,
            'builtinPermissions' => self::BUILTIN_PERMISSIONS,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.permissions.form', [
            'mode' => 'permission',
            'permission' => new Permission(['guard_name' => 'web']),
            'group' => null,
            'groupOptions' => $this->management->groupTree(),
            'parentOptions' => [],
            'builtinPermissions' => self::BUILTIN_PERMISSIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if ($request->filled('module') && is_array($request->input('actions')) && count($request->input('actions')) > 0) {
            return $this->storeBatch($request);
        }

        $data = $this->validatePermission($request, null);

        $permission = new Permission;
        $permission->forceFill([
            'name' => $data['name'],
            'label' => $data['label'] ?? null,
            'group_id' => $data['group_id'] ?? null,
            'guard_name' => 'web',
        ])->save();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? 'تم إنشاء الصلاحية بنجاح.'
            : 'Permission created successfully.');
    }

    private function storeBatch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'module' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/'],
            'actions' => ['required', 'array', 'min:1', 'max:20'],
            'actions.*' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/'],
            'module_label' => ['nullable', 'string', 'max:120'],
            'action_labels' => ['nullable', 'array'],
            'action_labels.*' => ['nullable', 'string', 'max:120'],
            'group_id' => ['nullable', 'integer', Rule::exists('um_permission_groups', 'id')],
        ], $this->validationMessages());

        $module = $data['module'];
        $moduleLabel = trim((string) ($data['module_label'] ?? ''));
        $actionLabels = is_array($data['action_labels'] ?? null) ? $data['action_labels'] : [];
        $groupId = $data['group_id'] ?? null;

        $actions = array_values(array_unique($data['actions']));
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($module, $moduleLabel, $actions, $actionLabels, $groupId, &$created, &$skipped): void {
            $candidateNames = array_map(fn (string $action): string => "{$module}.{$action}", $actions);
            $existing = Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $candidateNames)
                ->pluck('name')
                ->all();

            foreach ($actions as $action) {
                $name = "{$module}.{$action}";
                if (in_array($name, self::BUILTIN_PERMISSIONS, true) || in_array($name, $existing, true)) {
                    $skipped++;

                    continue;
                }

                $actionLabel = trim((string) ($actionLabels[$action] ?? ''));
                $label = null;
                if ($moduleLabel !== '' && $actionLabel !== '') {
                    $label = "{$moduleLabel} — {$actionLabel}";
                } elseif ($actionLabel !== '') {
                    $label = $actionLabel;
                }

                $permission = new Permission;
                $permission->forceFill([
                    'name' => $name,
                    'label' => $label,
                    'group_id' => $groupId,
                    'guard_name' => 'web',
                ])->save();
                $created++;
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? "تم إنشاء {$created} صلاحية (تم تخطي {$skipped} موجودة مسبقاً)."
            : "Created {$created} permission(s) (skipped {$skipped} already existing).");
    }

    public function edit(Request $request, Permission $permission): View
    {
        $this->authorizeAdmin($request);
        $this->ensureWebPermission($permission);

        return view('admin.permissions.form', [
            'mode' => 'permission',
            'permission' => $permission,
            'group' => null,
            'groupOptions' => $this->management->groupTree(),
            'parentOptions' => [],
            'builtinPermissions' => self::BUILTIN_PERMISSIONS,
        ]);
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $this->ensureWebPermission($permission);

        // Built-in permissions keep their route-critical names; label and group may change.
        $isBuiltin = in_array($permission->name, self::BUILTIN_PERMISSIONS, true);
        $data = $this->validatePermission($request, $permission, $isBuiltin);

        $permission->forceFill([
            'name' => $data['name'],
            'label' => $data['label'] ?? null,
            'group_id' => $data['group_id'] ?? null,
        ])->save();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? 'تم تحديث الصلاحية بنجاح.'
            : 'Permission updated successfully.');
    }

    public function destroy(Request $request, Permission $permission): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $this->ensureWebPermission($permission);

        abort_if(in_array($permission->name, self::BUILTIN_PERMISSIONS, true), 403, 'Built-in permissions cannot be deleted.');

        $permission->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? 'تم حذف الصلاحية بنجاح.'
            : 'Permission deleted successfully.');
    }

    public function createGroup(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.permissions.form', [
            'mode' => 'group',
            'permission' => null,
            'group' => (object) [
                'id' => null,
                'name_ar' => '',
                'name_en' => '',
                'parent_id' => null,
                'order_no' => 0,
            ],
            'groupOptions' => $this->management->groupTree(),
            'parentOptions' => $this->management->groupTree(),
            'builtinPermissions' => self::BUILTIN_PERMISSIONS,
        ]);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validateGroup($request, null);

        $this->management->storeGroup($data);

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? 'تم إنشاء مجموعة الصلاحيات بنجاح.'
            : 'Permission group created successfully.');
    }

    public function editGroup(Request $request, string $group): View
    {
        $this->authorizeAdmin($request);
        $row = $this->management->findGroup($group);
        $excluded = array_merge([(int) $row->id], $this->management->descendantIds((int) $row->id));

        return view('admin.permissions.form', [
            'mode' => 'group',
            'permission' => null,
            'group' => $row,
            'groupOptions' => $this->management->groupTree(),
            // Exclude the group itself and its descendants so the hierarchy cannot cycle.
            'parentOptions' => array_values(array_filter(
                $this->management->groupTree(),
                fn (array $item): bool => ! in_array((int) $item['group']->id, $excluded, true)
            )),
            'builtinPermissions' => self::BUILTIN_PERMISSIONS,
        ]);
    }

    public function updateGroup(Request $request, string $group): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $row = $this->management->findGroup($group);

        $data = $this->validateGroup($request, (int) $row->id);

        $this->management->updateGroup($row, $data);

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? 'تم تحديث مجموعة الصلاحيات بنجاح.'
            : 'Permission group updated successfully.');
    }

    public function destroyGroup(Request $request, string $group): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $row = $this->management->findGroup($group);

        // Keep children and permissions usable: detach them before removing the group.
        $this->management->destroyGroup($row);

        return redirect()->route('dash.permissions.index')->with('status', $this->isArabic()
            ? 'تم حذف مجموعة الصلاحيات بنجاح.'
            : 'Permission group deleted successfully.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }

    private function ensureWebPermission(Permission $permission): void
    {
        abort_unless($permission->guard_name === 'web', 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePermission(Request $request, ?Permission $permission, bool $isBuiltin = false): array
    {
        $permissionId = $permission?->id;

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('um_permissions', 'name')
                    ->where(fn ($query) => $query->where('guard_name', 'web'))
                    ->ignore($permissionId),
            ],
            'label' => ['nullable', 'string', 'max:255'],
            'group_id' => ['nullable', 'integer', Rule::exists('um_permission_groups', 'id')],
        ], $this->validationMessages());

        $name = $data['name'];

        if ($isBuiltin && $permission !== null && $name !== $permission->name) {
            throw ValidationException::withMessages([
                'name' => [$this->isArabic()
                    ? 'لا يمكن إعادة تسمية الصلاحية المدمجة.'
                    : 'Built-in permissions cannot be renamed.'],
            ]);
        }

        if (! $isBuiltin && in_array($name, self::BUILTIN_PERMISSIONS, true)) {
            throw ValidationException::withMessages([
                'name' => [$this->isArabic()
                    ? 'هذا الاسم محجوز لصلاحية مدمجة.'
                    : 'This name is reserved for a built-in permission.'],
            ]);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateGroup(Request $request, ?int $groupId): array
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', Rule::exists('um_permission_groups', 'id')],
            'order_no' => ['nullable', 'integer', 'min:0'],
        ], $this->validationMessages());

        $parentId = $data['parent_id'] ?? null;

        if ($groupId !== null && $parentId !== null
            && ((int) $parentId === $groupId || in_array((int) $parentId, $this->management->descendantIds($groupId), true))) {
            throw ValidationException::withMessages([
                'parent_id' => [$this->isArabic()
                    ? 'لا يمكن أن تكون المجموعة أباً لنفسها أو لمجموعة تابعة لها.'
                    : 'A group cannot be its own parent or a descendant of itself.'],
            ]);
        }

        return $data;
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
                'name.required' => 'اسم الصلاحية مطلوب.',
                'name.string' => 'اسم الصلاحية غير صالح.',
                'name.max' => 'اسم الصلاحية طويل جداً.',
                'name.unique' => 'اسم الصلاحية مستخدم بالفعل.',
                'label.string' => 'التسمية غير صالحة.',
                'label.max' => 'التسمية طويلة جداً.',
                'group_id.integer' => 'المجموعة المحددة غير صالحة.',
                'group_id.exists' => 'المجموعة المحددة غير موجودة.',
                'name_ar.required' => 'اسم المجموعة بالعربية مطلوب.',
                'name_ar.string' => 'اسم المجموعة بالعربية غير صالح.',
                'name_ar.max' => 'اسم المجموعة بالعربية طويل جداً.',
                'name_en.required' => 'اسم المجموعة بالإنجليزية مطلوب.',
                'name_en.string' => 'اسم المجموعة بالإنجليزية غير صالح.',
                'name_en.max' => 'اسم المجموعة بالإنجليزية طويل جداً.',
                'parent_id.integer' => 'المجموعة الأب غير صالحة.',
                'parent_id.exists' => 'المجموعة الأب غير موجودة.',
                'order_no.integer' => 'الترتيب غير صالح.',
                'order_no.min' => 'الترتيب يجب ألا يكون سالباً.',
                'module.required' => 'اختر القسم أولاً.',
                'module.regex' => 'اسم القسم غير صالح.',
                'actions.required' => 'اختر فعلاً واحداً على الأقل.',
                'actions.min' => 'اختر فعلاً واحداً على الأقل.',
                'actions.*.regex' => 'أحد الأفعال المحددة غير صالح.',
            ];
        }

        return [
            'name.required' => 'The permission name is required.',
            'name.string' => 'The permission name is invalid.',
            'name.max' => 'The permission name is too long.',
            'name.unique' => 'The permission name has already been taken.',
            'label.string' => 'The label is invalid.',
            'label.max' => 'The label is too long.',
            'group_id.integer' => 'The selected group is invalid.',
            'group_id.exists' => 'The selected group does not exist.',
            'name_ar.required' => 'The Arabic group name is required.',
            'name_ar.string' => 'The Arabic group name is invalid.',
            'name_ar.max' => 'The Arabic group name is too long.',
            'name_en.required' => 'The English group name is required.',
            'name_en.string' => 'The English group name is invalid.',
            'name_en.max' => 'The English group name is too long.',
            'parent_id.integer' => 'The parent group is invalid.',
            'parent_id.exists' => 'The parent group does not exist.',
            'order_no.integer' => 'The order is invalid.',
            'order_no.min' => 'The order must not be negative.',
            'module.required' => 'Please select a module.',
            'module.regex' => 'The module key is invalid.',
            'actions.required' => 'Please select at least one action.',
            'actions.min' => 'Please select at least one action.',
            'actions.*.regex' => 'One of the selected actions is invalid.',
        ];
    }
}
