<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\LookupManagement;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LookupController extends Controller
{
    public function __construct(private readonly LookupManagement $management, private readonly PanelContext $panel) {}

    // Only these lookup tables are reachable; route segments never reach SQL directly.

    // Seeded codes are referenced across the app and must keep their code and row.

    public function index(Request $request): View
    {
        return view('admin.lookups.index', $this->management->index($request));
    }

    public function create(Request $request, string $table): View
    {
        $this->panel->authorizeAdmin($request);
        $this->ensureTable($table);

        return view('admin.lookups.form', [
            'table' => $table,
            'labelKey' => LookupManagement::TABLES[$table],
            'lookup' => (object) [
                'id' => null,
                'code' => '',
                'name' => '',
                'is_active' => true,
            ],
            'hasActive' => $this->management->hasActiveColumn($table),
            'isSeeded' => false,
        ]);
    }

    public function store(Request $request, string $table): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $this->ensureTable($table);

        $data = $this->validateLookup($request, $table, null);
        $now = now();
        $row = [
            'code' => $data['code'],
            'name' => $data['name'],
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if ($this->management->hasActiveColumn($table)) {
            $row['is_active'] = $request->has('is_active')
                ? $request->boolean('is_active')
                : true;
        }

        $this->management->store($table, $row);

        return redirect()->route('dash.lookups.index')->with('status', $this->isArabic()
            ? 'تم إنشاء عنصر القائمة بنجاح.'
            : 'Lookup item created successfully.');
    }

    public function edit(Request $request, string $table, string $lookup): View
    {
        $this->panel->authorizeAdmin($request);
        $this->ensureTable($table);

        $row = $this->management->findRow($table, $lookup);

        return view('admin.lookups.form', [
            'table' => $table,
            'labelKey' => LookupManagement::TABLES[$table],
            'lookup' => $row,
            'hasActive' => $this->management->hasActiveColumn($table),
            'isSeeded' => in_array($row->code, LookupManagement::SEEDED_CODES[$table], true),
        ]);
    }

    public function update(Request $request, string $table, string $lookup): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $this->ensureTable($table);

        $row = $this->management->findRow($table, $lookup);
        $data = $this->validateLookup($request, $table, $row);
        $values = [
            'code' => $data['code'],
            'name' => $data['name'],
            'updated_at' => now(),
        ];

        if ($this->management->hasActiveColumn($table)) {
            $values['is_active'] = $request->has('is_active')
                ? $request->boolean('is_active')
                : (bool) $row->is_active;
        }

        $this->management->update($table, $row, $values);

        return redirect()->route('dash.lookups.index')->with('status', $this->isArabic()
            ? 'تم تحديث عنصر القائمة بنجاح.'
            : 'Lookup item updated successfully.');
    }

    public function destroy(Request $request, string $table, string $lookup): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $this->ensureTable($table);

        $row = $this->management->findRow($table, $lookup);

        abort_if(
            in_array($row->code, LookupManagement::SEEDED_CODES[$table], true),
            403,
            'Seeded lookup codes cannot be deleted.'
        );

        $this->management->destroy($table, $row);

        return redirect()->route('dash.lookups.index')->with('status', $this->isArabic()
            ? 'تم حذف عنصر القائمة بنجاح.'
            : 'Lookup item deleted successfully.');
    }

    private function ensureTable(string $table): void
    {
        abort_unless(isset(LookupManagement::TABLES[$table]), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLookup(Request $request, string $table, ?object $row): array
    {
        $rules = [
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9][a-z0-9_-]*$/',
                Rule::unique($table, 'code')->ignore($row?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ];

        if ($this->management->hasActiveColumn($table)) {
            $rules['is_active'] = ['sometimes', 'boolean'];
        }

        $data = $request->validate($rules, $this->validationMessages());
        $seeded = LookupManagement::SEEDED_CODES[$table];
        $code = $data['code'];

        if ($row !== null && in_array($row->code, $seeded, true) && $code !== $row->code) {
            throw ValidationException::withMessages([
                'code' => [$this->isArabic()
                    ? 'لا يمكن إعادة تسمية أكواد القوائم المزروعة.'
                    : 'Seeded lookup codes cannot be renamed.'],
            ]);
        }

        if (in_array($code, $seeded, true) && ($row === null || $code !== $row->code)) {
            throw ValidationException::withMessages([
                'code' => [$this->isArabic()
                    ? 'هذا الكود محجوز لعنصر مزروع.'
                    : 'This code is reserved for a seeded lookup item.'],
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
                'code.required' => 'الكود مطلوب.',
                'code.string' => 'الكود غير صالح.',
                'code.max' => 'الكود طويل جداً.',
                'code.regex' => 'الكود يجب أن يحتوي على أحرف صغيرة وأرقام وشرطات فقط.',
                'code.unique' => 'هذا الكود مستخدم بالفعل.',
                'name.required' => 'الاسم مطلوب.',
                'name.string' => 'الاسم غير صالح.',
                'name.max' => 'الاسم طويل جداً.',
                'is_active.boolean' => 'قيمة التفعيل غير صالحة.',
            ];
        }

        return [
            'code.required' => 'The code is required.',
            'code.string' => 'The code is invalid.',
            'code.max' => 'The code is too long.',
            'code.regex' => 'The code may only contain lowercase letters, numbers, hyphens, and underscores.',
            'code.unique' => 'The code has already been taken.',
            'name.required' => 'The name is required.',
            'name.string' => 'The name is invalid.',
            'name.max' => 'The name is too long.',
            'is_active.boolean' => 'The active value is invalid.',
        ];
    }
}
