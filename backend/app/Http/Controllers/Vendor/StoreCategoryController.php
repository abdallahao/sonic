<?php

namespace App\Http\Controllers\Vendor;

use App\Models\Category;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;

final class StoreCategoryController
{
    use RunsWorkbook;

    private const HEADERS = ['Name', 'Description', 'Scope'];

    public function __construct(private PanelContext $panel) {}

    private function vendor(Request $request): Vendor
    {
        $user = $this->panel->panelUser($request);
        abort_unless($this->panel->isVendor($user), 403);
        $v = $this->panel->ownVendor($user);
        abort_unless($v && $this->panel->vendorIsActive($v), 403);

        return $v;
    }

    private function workbook(?string $path, array $rows = []): string
    {
        $cmd = [PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3', base_path('scripts/products.py')];
        $payload = ['sheet' => 'Categories', 'headers' => self::HEADERS, 'ar' => $this->panel->isArabic(), 'rows' => $rows, 'guide' => ['Name, Description, Scope (store / public)', 'كل صف تصنيف جديد. النطاق store للمتجر أو public للمراجعة.']];
        try {
            $out = $path ? $this->excelResult([...$cmd, $path, 'categories']) : $this->excelResult($cmd, json_encode($payload, JSON_THROW_ON_ERROR));
        } catch (ProcessTimedOutException) {
            $out = null;
        }
        if (! $out) {
            throw ValidationException::withMessages(['file' => $this->panel->isArabic() ? 'تعذر معالجة ملف Excel.' : 'Cannot process workbook.']);
        }

        return $out;
    }

    public function index(Request $request, ?string $file = null)
    {
        $admin = $this->panel->isAdmin($this->panel->panelUser($request));
        $query = Category::query()->with('vendor')->latest('id');
        if ($admin) {
            $query->where('requests_public', true);
        } else {
            $query->where('vendor_id', $this->vendor($request)->id);
        }
        if ($file) {
            $rows = $file === 'template' ? [] : $query->get()->map(fn ($c) => [$c->name, $c->description, $c->requests_public ? 'public' : 'store'])->all();

            return response($this->workbook(null, $rows), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="categories-'.$file.'.xlsx"', 'Cache-Control' => 'private, no-store']);
        }

        return view('vendor.store-categories', ['categories' => $query->paginate(25), 'admin' => $admin]);
    }

    public function store(Request $request)
    {
        $vendor = $this->vendor($request);
        $ar = $this->panel->isArabic();
        $request->validate(['file' => 'nullable|file|max:5120|extensions:xlsx']);
        $rows = [1 => [$request->input('name'), $request->input('description'), $request->input('scope')]];
        if ($request->hasFile('file')) {
            $rows = json_decode($this->workbook($request->file('file')->getRealPath()), true);
            if (($rows[1] ?? []) !== self::HEADERS || count($rows) < 2) {
                throw ValidationException::withMessages(['file' => $ar ? 'استخدم القالب وأضف تصنيفاً.' : 'Use the template and add a row.']);
            }
            unset($rows[1]);
        }
        DB::transaction(function () use ($rows, $vendor, $ar) {
            $shop = Vendor::active()->whereKey($vendor->id)->where('user_id', $vendor->user_id)->lockForUpdate()->firstOrFail();
            foreach ($rows as $n => $row) {
                validator(['row' => $row], ['row' => 'array|size:3', 'row.0' => 'required|string|max:255', 'row.1' => 'nullable|string|max:5000', 'row.2' => 'required|in:store,public'], ['*' => ($ar ? 'صف غير صالح ' : 'Invalid row ').$n])->validate();
                [$name,$description,$scope] = $row;
                if (Category::where('vendor_id', $shop->id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
                    throw ValidationException::withMessages(['name' => ($ar ? 'تصنيف مكرر في الصف ' : 'Duplicate category in row ').$n]);
                }
                $public = $scope === 'public';
                (new Category)->forceFill(['name' => $name, 'description' => $description, 'vendor_id' => $shop->id, 'vendor_type' => $shop->type_id, 'requests_public' => $public, 'status_id' => $this->panel->lookupId('pm_categories_status', $public ? 'inactive' : 'active')])->save();
            }
        });

        return back()->with('status', $ar ? 'تم حفظ التصنيفات.' : 'Categories saved.');
    }

    public function decide(Request $request, int $id)
    {
        $this->panel->authorizeAdmin($request);
        $decision = $request->validate(['decision' => 'required|in:approve,reject'])['decision'];
        DB::transaction(function () use ($id, $decision) {
            $category = Category::where('requests_public', true)->whereNotNull('vendor_id')->lockForUpdate()->findOrFail($id);
            if ($decision === 'reject') {
                $category->delete();

                return;
            }
            $category->forceFill(['vendor_id' => null, 'requests_public' => false, 'status_id' => $this->panel->lookupId('pm_categories_status', 'active')])->save();
        });

        return back();
    }
}
