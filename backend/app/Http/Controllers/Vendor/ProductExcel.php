<?php

namespace App\Http\Controllers\Vendor;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;

trait ProductExcel
{
    use RunsWorkbook;

    private function columns(bool $ar, bool $admin): array
    {
        $names = $ar ? ['كود المنتج', 'الاسم', 'الوصف', 'التصنيف', 'العملة', 'المورّد']
                     : ['Product code', 'Name', 'Description', 'Category', 'Currency', 'Vendor'];

        return array_slice($names, 0, $admin ? 6 : 5);
    }

    public function excel(Request $request, string $action = 'page')
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $admin = $this->panel->isAdmin($user);
        $ar = $this->panel->isArabic();
        $vendor = $admin ? null : $this->panel->ownVendor($user);
        abort_if(! $admin && (! $vendor || ! $this->panel->vendorIsActive($vendor)), 403);
        $guide = $ar ? ['منتجات Sonic • كل الحقول مطلوبة', 'أدخل منتجاً في كل صف من ورقة Products. اختر التصنيف والعملة من القوائم.',
            'الكود هو مفتاح التحديث. تغييره قد ينشئ منتجاً جديداً. لا تغيّر العناوين ولا تستخدم صيغاً.',
            'حتى 1000 منتج في الملف. مثال للكود 00042 والاسم حليب والوصف عبوة لتر.']
            : ['Sonic products • All fields required', 'One product per row on Products. Use the dropdowns.',
                'Code identifies updates. Changing it can create a product. Keep headers and avoid formulas.',
                'Up to 1,000 products. Example code 00042, name Milk, description One litre.'];
        $page = 'vendor.products.excel';
        if ($action === 'page') {
            return view($page, compact('ar', 'guide'));
        }
        $headers = $this->columns($ar, $admin);
        $lists = [
            $this->queries->activeCategories($vendor?->id)->mapWithKeys(fn ($v) => [$v->id => $v->id.' · '.$v->name]),
            $this->queries->currencies()->mapWithKeys(fn ($v) => [$v->id => $v->id.' · '.$v->code]),
        ];
        if ($admin) {
            $lists[] = $this->panel->activeVendors()->mapWithKeys(fn ($v) => [$v->id => $v->id.' · '.$v->company_name]);
        }
        $cmd = [PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3', base_path('scripts/products.py')];
        $error = fn ($message) => throw ValidationException::withMessages(['file' => $message]);
        if (in_array($action, ['template', 'export'])) {
            $rows = [];
            if ($action === 'export') {
                $products = Product::when(! $admin, fn ($q) => $q->where('vendor_id', $vendor->id))->orderBy('id')->get();
                foreach ($products as $p) {
                    $row = [$p->product_code, $p->name, $p->description];
                    foreach ($lists as $i => $list) {
                        $id = [$p->category_id, $p->currency_id, $p->vendor_id][$i];
                        $row[] = $list->get($id, (string) $id);
                    }
                    $rows[] = $row;
                }
            }
            $lists = array_map(fn ($list) => $list->values(), $lists);
            $input = json_encode(compact('ar', 'headers', 'lists', 'rows', 'guide'), JSON_THROW_ON_ERROR);
            $xlsx = $this->excelResult($cmd, $input);
            if (! $xlsx || ! str_starts_with($xlsx, 'PK')) {
                $error($ar ? 'تعذر إنشاء ملف Excel. تحقق من تثبيت Python و openpyxl.' : 'Cannot generate Excel. Check Python and openpyxl.');
            }

            return response($xlsx, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="sonic-'.$action.'.xlsx"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        $key = 'products:'.$user->id.':excel:';
        $cache = Cache::store('file');
        $confirm = $action === 'confirm';
        if ($confirm) {
            $request->validate(['token' => 'required|string|size:40']);
            $batch = $cache->pull($key.hash('sha256', (string) $request->input('token')));
            if (! $batch || $batch['token'] !== $request->input('token')) {
                $error($ar ? 'انتهت المعاينة. ارفع الملف مجدداً.' : 'Preview expired. Upload again.');
            }
            $rows = $batch['rows'];
            $mode = $batch['mode'];
        } else {
            $request->validate(['file' => 'required|file|max:2048|extensions:xlsx', 'mode' => 'required|in:create,update,both']);
            $mode = $request->input('mode');
            try {
                $output = $this->excelResult([...$cmd, $request->file('file')->getRealPath()]);
                $rows = json_decode($output ?? '', true);
            } catch (ProcessTimedOutException) {
                $rows = null;
            }
            if (! $rows || count($rows) < 2 ||
                ! in_array($rows[1] ?? null, [$this->columns(true, $admin), $this->columns(false, $admin)], true)) {
                $error($ar ? 'استخدم القالب الأصلي مع صف واحد على الأقل وبدون صيغ.' : 'Use the original template with at least one row and no formulas.');
            }
            unset($rows[1]);
        }
        $batch ??= null;
        [$preview, $versions, $counts] = $this->import->process($request, $user, $vendor, $admin, $ar, $rows, $lists, $mode, $headers, $confirm, $batch, $error);
        if ($confirm) {
            return redirect()->route('dash.products.index')->with('status', $ar ? 'تم استيراد المنتجات.' : 'Products imported.');
        }
        $token = bin2hex(random_bytes(20));
        if (! $counts['error']) {
            $cache->put($key.hash('sha256', $token), compact('rows', 'versions', 'mode', 'token'), 600);
        }

        return view($page, compact('ar', 'guide', 'counts', 'preview', 'token'));
    }
}
