<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\PanelContext;
use App\Services\Panel\SettingManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private readonly SettingManagement $management, private readonly PanelContext $panel) {}

    // Only these settings tables are reachable; route segments never reach SQL directly.

    private const ALIASES = [
        'country' => 'countries',
        'core_countries' => 'countries',
        'province' => 'provinces',
        'core_country_provinces' => 'provinces',
        'currency' => 'currencies',
        'core_currencies' => 'currencies',
    ];

    // Seeded local currency is used by pricing and payment fallbacks; keep its code stable.

    public function index(Request $request): View
    {
        return view('admin.settings.index', $this->management->index($request));
    }

    public function create(Request $request, string $type): View
    {
        $this->panel->authorizeAdmin($request);
        $type = $this->resolveType($type);

        return view('admin.settings.form', [
            'type' => $type,
            'item' => (object) [
                'id' => null,
                'name' => '',
                'country_id' => null,
                'code' => '',
                'symbol' => '',
            ],
            'countries' => $this->management->countryOptions(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $type = $this->resolveType($type);

        $data = $this->validateSetting($request, $type, null);
        $now = now();
        $values = $data + [
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->management->store($type, $values);

        return redirect()->route('dash.settings.index')->with('status', $this->savedMessage($type, true));
    }

    public function edit(Request $request, string $type, string $setting): View
    {
        $this->panel->authorizeAdmin($request);
        $type = $this->resolveType($type);

        return view('admin.settings.form', [
            'type' => $type,
            'item' => $this->management->findRow($type, $setting),
            'countries' => $this->management->countryOptions(),
        ]);
    }

    public function update(Request $request, string $type, string $setting): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $type = $this->resolveType($type);
        $row = $this->management->findRow($type, $setting);

        $data = $this->validateSetting($request, $type, $row);
        $data['updated_at'] = now();

        $this->management->update($type, $row, $data);

        return redirect()->route('dash.settings.index')->with('status', $this->savedMessage($type, false));
    }

    public function destroy(Request $request, string $type, string $setting): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $type = $this->resolveType($type);
        $row = $this->management->findRow($type, $setting);

        abort_if($this->management->isReferenced($type, $row), 403, $this->referencedMessage($type));

        // Core tables use soft deletes; rows stay linked for historical references.
        $this->management->destroy($type, $row);

        return redirect()->route('dash.settings.index')->with('status', $this->deletedMessage($type));
    }

    private function resolveType(string $type): string
    {
        $type = self::ALIASES[$type] ?? $type;

        abort_unless(isset(SettingManagement::TYPES[$type]), 404);

        return $type;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSetting(Request $request, string $type, ?object $row): array
    {
        $isArabic = $this->isArabic();

        if ($type === 'countries') {
            $data = $request->validate([
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('core_countries', 'name')
                        ->where(fn ($query) => $query->whereNull('deleted_at'))
                        ->ignore($row?->id),
                ],
            ], $this->validationMessages($isArabic));

            return ['name' => $data['name']];
        }

        if ($type === 'provinces') {
            $countryId = (int) $request->input('country_id');

            $data = $request->validate([
                'country_id' => [
                    'required',
                    'integer',
                    Rule::exists('core_countries', 'id')->where(fn ($query) => $query->whereNull('deleted_at')),
                ],
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('core_country_provinces', 'name')
                        ->where(fn ($query) => $query->where('country_id', $countryId)->whereNull('deleted_at'))
                        ->ignore($row?->id),
                ],
            ], $this->validationMessages($isArabic));

            return [
                'country_id' => (int) $data['country_id'],
                'name' => $data['name'],
            ];
        }

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
                Rule::unique('core_currencies', 'code')->ignore($row?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'symbol' => ['required', 'string', 'max:10'],
        ], $this->validationMessages($isArabic));

        if ($row !== null
            && in_array($row->code, SettingManagement::SEEDED_CURRENCY_CODES, true)
            && $data['code'] !== $row->code) {
            throw ValidationException::withMessages([
                'code' => [$isArabic
                    ? 'لا يمكن إعادة تسمية كود العملة المزروعة.'
                    : 'Seeded currency codes cannot be renamed.'],
            ]);
        }

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'symbol' => $data['symbol'],
        ];
    }

    private function savedMessage(string $type, bool $created): string
    {
        $isArabic = $this->isArabic();
        $labels = [
            'countries' => ['country', 'الدولة', 'State'],
            'provinces' => ['province', 'المنطقة', 'Province'],
            'currencies' => ['currency', 'العملة', 'Currency'],
        ][$type];
        $noun = $isArabic ? $labels[1] : $labels[2];

        if ($isArabic) {
            return $created ? "تم إنشاء {$noun} بنجاح." : "تم تحديث {$noun} بنجاح.";
        }

        return $created ? "{$noun} created successfully." : "{$noun} updated successfully.";
    }

    private function deletedMessage(string $type): string
    {
        $noun = [
            'countries' => ['الدولة', 'Country'],
            'provinces' => ['المنطقة', 'Province'],
            'currencies' => ['العملة', 'Currency'],
        ][$type];

        return $this->isArabic()
            ? "تم حذف {$noun[0]} بنجاح."
            : "{$noun[1]} deleted successfully.";
    }

    private function referencedMessage(string $type): string
    {
        $isArabic = $this->isArabic();

        if ($type === 'currencies') {
            return $isArabic
                ? 'لا يمكن حذف عملة مزروعة أو مستخدمة في المنتجات أو المدفوعات.'
                : 'Seeded or referenced currencies cannot be deleted.';
        }

        return $isArabic
            ? 'لا يمكن حذف سجل مرتبط بسجلات أخرى.'
            : 'Referenced records cannot be deleted.';
    }

    private function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(bool $isArabic): array
    {
        if ($isArabic) {
            return [
                'name.required' => 'الاسم مطلوب.',
                'name.string' => 'الاسم غير صالح.',
                'name.max' => 'الاسم طويل جداً.',
                'name.unique' => 'هذا الاسم مستخدم بالفعل.',
                'country_id.required' => 'الدولة مطلوبة.',
                'country_id.integer' => 'الدولة غير صالحة.',
                'country_id.exists' => 'الدولة المحددة غير موجودة.',
                'code.required' => 'الكود مطلوب.',
                'code.string' => 'الكود غير صالح.',
                'code.size' => 'يجب أن يتكون كود العملة من 3 أحرف.',
                'code.regex' => 'يجب أن يتكون كود العملة من 3 أحرف لاتينية كبيرة.',
                'code.unique' => 'كود العملة مستخدم بالفعل.',
                'symbol.required' => 'الرمز مطلوب.',
                'symbol.string' => 'الرمز غير صالح.',
                'symbol.max' => 'الرمز طويل جداً.',
            ];
        }

        return [
            'name.required' => 'The name is required.',
            'name.string' => 'The name is invalid.',
            'name.max' => 'The name is too long.',
            'name.unique' => 'The name has already been taken.',
            'country_id.required' => 'The country is required.',
            'country_id.integer' => 'The country is invalid.',
            'country_id.exists' => 'The selected country does not exist.',
            'code.required' => 'The code is required.',
            'code.string' => 'The code is invalid.',
            'code.size' => 'The currency code must be exactly 3 characters.',
            'code.regex' => 'The currency code must be 3 uppercase letters.',
            'code.unique' => 'The currency code has already been taken.',
            'symbol.required' => 'The symbol is required.',
            'symbol.string' => 'The symbol is invalid.',
            'symbol.max' => 'The symbol is too long.',
        ];
    }
}
