<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\ProductInput;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\Panel\ProductAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProductImport
{
    public function __construct(
        private readonly ProductInput $input,
        private readonly ProductAccess $policy,
        private readonly ProductWriter $writer,
    ) {}

    public function process(Request $request, User $user, ?Vendor $vendor, bool $admin, bool $ar, array $rows, array $lists, string $mode, array $headers, bool $confirm, ?array $batch, callable $error): array
    {
        $preview = $seen = $versions = [];
        $counts = ['create' => 0, 'update' => 0, 'same' => 0, 'error' => 0];
        DB::transaction(function () use ($request, $user, $vendor, $admin, $ar, $rows, $lists, $mode, $headers, $confirm, $batch, $error, &$preview, &$seen, &$versions, &$counts) {
            foreach ($rows as $n => $row) {
                [$code,$name,$description] = array_pad($row, 3, '');
                $p = Product::when(! $admin, fn ($q) => $q->where('vendor_id', $vendor->id))
                    ->where('product_code', $code)->when($confirm, fn ($q) => $q->lockForUpdate())->first();
                if ($p) {
                    $this->policy->authorizeProduct($user, 'update', $p);
                }
                $versions[$n] = hash('sha256', serialize([$vendor?->id, $p?->getAttributes()]));
                if ($confirm && $versions[$n] !== $batch['versions'][$n]) {
                    $error($ar ? 'تغيّرت المنتجات. أعد المعاينة.' : 'Products changed. Preview again.');
                }
                $data = ['product_code' => $code, 'name' => $name, 'description' => $description];
                $issues = [];
                $normalized = mb_strtolower($code);
                if (isset($seen[$normalized])) {
                    $issues[] = $ar ? 'كود مكرر' : 'Duplicate code';
                }
                $seen[$normalized] = true;
                if (($p && $mode === 'create') || (! $p && $mode === 'update')) {
                    $issues[] = $ar ? 'الكود لا يناسب وضع الاستيراد' : 'Code conflicts with import mode';
                }
                foreach ($lists as $i => $list) {
                    $id = $list->search($row[$i + 3] ?? '', true);
                    if (! $id || ($i === 2 && $p && $p->vendor_id != $id)) {
                        $issues[] = $headers[$i + 3];
                    }
                    $data[['category_id', 'currency_id', 'vendor_id'][$i]] = $id;
                }
                $input = $request->duplicate([], $data, [], [], []);
                try {
                    $this->input->validateProduct($input, $admin, $p);
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $field => $messages) {
                        $label = $headers[array_search($field, array_keys($data), true)] ?? $field;
                        $issues[] = $ar ? $label.' — '.(empty($data[$field]) ? 'مطلوب' : ($field === 'product_code' ? 'غير متاح أو طويل' : 'قيمة غير صالحة أو طويلة')) : $messages[0];
                    }
                }
                $kind = $issues ? 'error' : ($p ? 'update' : 'create');
                if ($kind === 'update' && ! array_diff_assoc($data, $p->getAttributes())) {
                    $kind = 'same';
                }
                $counts[$kind]++;
                $preview[$n] = [$code, $name, $kind, implode(' • ', array_unique($issues))];
                if ($confirm) {
                    if ($issues) {
                        $error($ar ? 'تعذّر الحفظ. أعد المعاينة.' : 'Cannot save. Preview again.');
                    }
                    if ($kind === 'create') {
                        $this->writer->store($input);
                    }
                    if ($kind === 'update') {
                        $this->writer->update($input, $p);
                    }
                }
            }
        });

        return [$preview, $versions, $counts];
    }
}
