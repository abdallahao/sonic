<?php

namespace App\Http\Controllers\Vendor;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorDraft;
use App\Services\Panel\DraftReview;
use App\Services\Panel\PanelContext;
use App\Services\Panel\ProductQueries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DraftController
{
    use RunsWorkbook;

    private const HEADERS = ['Name', 'Description', 'Category ID', 'Currency ID', 'Product ID'];

    public function __construct(private DraftReview $review, private ProductQueries $queries, private PanelContext $panel) {}

    private function shop(Request $request): Vendor
    {
        $u = $request->user('web');
        abort_unless($u->hasRole('VendorStaff', 'web'), 403);

        return Vendor::active()->whereKey($u->staff_vendor_id)->firstOrFail();
    }

    public function index(Request $request)
    {
        $actor = $request->user('web');
        $staff = $actor->hasRole('VendorStaff', 'web');
        $admin = $this->panel->isAdmin($actor);
        $query = VendorDraft::latest('id');
        $edit = $product = null;
        $options = collect();
        $products = $categories = $currencies = collect();
        if ($staff) {
            $shop = $this->shop($request);
            $query->whereVendorId($shop->id)->whereAuthorId($actor->id);
            if ($request->filled('edit')) {
                $edit = (clone $query)->whereStage('vendor')->findOrFail($request->integer('edit'));
            }
            $products = Product::whereVendorId($shop->id)->orderBy('name')->paginate(25, ['*'], 'products')->withQueryString();
            $categories = $this->queries->activeCategories($shop->id);
            $currencies = $this->queries->currencies();
            $pid = $edit ? $edit->product_id : $request->integer('product');
            if ($pid) {
                $product = Product::whereVendorId($shop->id)->with('variations.options')->findOrFail($pid);
            }
            $cat = $product?->category_id ?? $edit?->payload['category_id'] ?? $request->integer('category');
            if ($categories->contains('id', $cat)) {
                $options = $this->review->options($cat)->groupBy('type_id');
            }
        } elseif ($admin) {
            $query->whereStage('admin');
        } else {
            $query->whereStage('vendor')->whereIn('vendor_id', Vendor::active()->whereUserId($actor->id)->select('id'));
        }
        $drafts = $query->paginate(25)->withQueryString();

        return view('vendor.drafts', compact('staff', 'admin', 'drafts', 'products', 'edit', 'product', 'options', 'categories', 'currencies'));
    }

    private function command(): array
    {
        return [PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3', base_path('scripts/products.py')];
    }

    public function template(Request $request)
    {
        $shop = $this->shop($request);
        $input = ['headers' => self::HEADERS, 'ar' => $this->panel->isArabic(), 'guide' => ['Leave Product ID blank to create.', 'اترك رقم المنتج فارغاً للإضافة.'], 'rows' => [], 'lists' => [$this->queries->currencies()->pluck('id')->all(), Product::whereVendorId($shop->id)->pluck('id')->all()]];
        $bytes = $this->excelResult($this->command(), json_encode($input, JSON_THROW_ON_ERROR));
        abort_unless($bytes, 503);

        return response($bytes, 200, ['Content-Disposition' => 'attachment; filename="drafts.xlsx"', 'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function store(Request $request)
    {
        $shop = $this->shop($request);
        $request->validate(['file' => 'nullable|file|extensions:xlsx|max:2048', 'draft_id' => 'nullable|integer']);
        $rows = [$request->all()];
        if ($request->hasFile('file')) {
            $rows = json_decode($this->excelResult([...$this->command(), $request->file('file')->getRealPath()]) ?? '', true);
            if (($rows[1] ?? []) !== self::HEADERS || count($rows) < 2) {
                throw ValidationException::withMessages(['file' => 'Invalid Excel template / ملف غير صالح']);
            }
            unset($rows[1]);
            foreach ($rows as $n => $values) {
                if (count($values) > 5) {
                    throw ValidationException::withMessages(['file' => "Row $n"]);
                }
                $rows[$n] = array_combine(['name', 'description', 'category_id', 'currency_id', 'product_id'], array_pad($values, 5, null)) + ['kind' => 'product'];
            }
        }
        DB::transaction(function () use ($request, $rows, $shop) {
            foreach ($rows as $row) {
                $this->review->submit($request->user('web'), $shop, $row, $request->hasFile('file') ? null : $request->input('draft_id'));
            }
        });

        return redirect()->route('dash.drafts.index');
    }

    public function decide(Request $request, int $id)
    {
        $this->review->decide($request, $id);

        return back();
    }
}
