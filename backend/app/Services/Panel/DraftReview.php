<?php

namespace App\Services\Panel;

use App\Contracts\ImageStorage;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\VariationAttribute;
use App\Models\Vendor;
use App\Models\VendorDraft;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DraftReview
{
    public function __construct(private PanelContext $panel, private ProductWriter $writer) {}

    private function version(Product $p): string
    {
        return hash('sha256', serialize([$p->getAttributes(), $p->variations()->orderBy('id')->with('options')->get()->toArray()]));
    }

    public function options(int $category)
    {
        return DB::table('pm_product_category_attribute_types as c')
            ->join('pm_product_attribute_type_values as v', 'v.attribute_type_id', '=', 'c.attribute_type_id')
            ->join('pm_product_attribute_types as t', 't.id', '=', 'v.attribute_type_id')
            ->where('c.category_id', $category)->get(['v.id', 't.id as type_id', 'v.name', 't.name as attribute']);
    }

    public function submit(User $actor, Vendor $vendor, array $input, ?int $draftId = null): void
    {
        $data = validator($input, [
            'kind' => 'required|in:category,product', 'name' => 'required|string|max:255', 'description' => 'required|string|max:5000',
            'product_id' => 'nullable|integer', 'category_id' => 'required_if:kind,product|nullable|integer',
            'currency_id' => 'required_if:kind,product|nullable|integer|exists:core_currencies,id',
            'options' => 'nullable|array|max:50', 'options.*' => 'integer|distinct', 'variation_id' => 'nullable|integer',
            'image' => 'nullable|file|max:5120|mimes:jpg,png,webp',
            'price' => 'prohibited', 'quantity' => 'prohibited', 'initial_stock' => 'prohibited', 'initial_price' => 'prohibited', 'admin_status' => 'prohibited', 'vendor_id' => 'prohibited', 'status_id' => 'prohibited',
        ])->validate();
        $draft = $draftId ? VendorDraft::where('author_id', $actor->id)->where('vendor_id', $vendor->id)->where('stage', 'vendor')->lockForUpdate()->findOrFail($draftId) : new VendorDraft;
        $product = null;
        if ($data['kind'] === 'product') {
            $product = empty($data['product_id']) ? null : Product::where('vendor_id', $vendor->id)->lockForUpdate()->findOrFail($data['product_id']);
            Category::where(fn ($q) => $q->whereNull('vendor_id')->orWhere('vendor_id', $vendor->id))->where('status_id', $this->panel->lookupId('pm_categories_status', 'active'))->findOrFail($data['category_id']);
            if ($product && $product->currency_id != $data['currency_id']) {
                throw ValidationException::withMessages(['currency_id' => 'لا يمكن تغيير العملة. Currency cannot be changed.']);
            }
            if ($product && $product->category_id != $data['category_id']) {
                throw ValidationException::withMessages(['category_id' => 'لا يمكن تغيير تصنيف منتج قائم من حساب الموظف.']);
            }
            if (! empty($data['options'])) {
                $data['options'] = $this->validateOptions($data);
                if ($product) {
                    $product->variations()->findOrFail($data['variation_id'] ?? 0);
                }
            }
            if (isset($data['image'])) {
                if (! app()->bound(ImageStorage::class) || ! function_exists('imagewebp')) {
                    throw ValidationException::withMessages(['image' => app()->getLocale() === 'ar'
                        ? 'رفع الصور غير متاح حالياً.'
                        : 'Image uploads are currently unavailable.']);
                }
                $data['media'] = app(MediaService::class)->storeImage($data['image']);
            } elseif (isset($draft->payload['media'])) {
                $data['media'] = $draft->payload['media'];
            }
            unset($data['image']);
        } else {
            $data = array_intersect_key($data, array_flip(['kind', 'name', 'description']));
        }
        $draft->forceFill(['vendor_id' => $vendor->id, 'author_id' => $actor->id, 'stage' => 'vendor', 'product_id' => $product?->id, 'version' => $product ? $this->version($product) : null, 'kind' => $data['kind'], 'payload' => $data])->save();
    }

    private function validateOptions(array $data): array
    {
        $values = $this->options($data['category_id'])->whereIn('id', $data['options']);
        if ($values->unique('type_id')->count() !== count($data['options'])) {
            throw ValidationException::withMessages(['options' => 'راجع خصائص التصنيف. Select one value per attribute.']);
        }

        return $values->pluck('id', 'type_id')->all();
    }

    public function decide(Request $request, int $id): void
    {
        $actor = $this->panel->panelUser($request);
        $this->panel->authorizePanel($actor);
        $admin = $this->panel->isAdmin($actor);
        $decision = $request->validate(['decision' => 'required|in:approve,reject'])['decision'];
        DB::transaction(function () use ($request, $actor, $admin, $decision, $id) {
            $draft = VendorDraft::where('stage', $admin ? 'admin' : 'vendor')->whereIn('vendor_id', Vendor::active()->when(! $admin, fn ($v) => $v->where('user_id', $actor->id))->select('id'))->lockForUpdate()->findOrFail($id);
            $shop = Vendor::active()->when(! $admin, fn ($v) => $v->where('user_id', $actor->id))->lockForUpdate()->findOrFail($draft->vendor_id);
            abort_if($actor->id == $draft->author_id, 403);
            $data = $draft->payload;
            $expectedHash = (string) $request->input('payload_hash', '');
            if ($expectedHash !== '' && hash_equals(hash('sha256', json_encode($draft->payload)), $expectedHash) === false) {
                throw ValidationException::withMessages(['draft' => app()->getLocale() === 'ar'
                    ? 'تغيّرت المسودة بعد فتح الصفحة. راجع النسخة الأحدث ثم أعد المحاولة.'
                    : 'This draft changed after you opened it. Review the latest version and try again.']);
            }
            if ($decision === 'reject') {
                $draft->stage = 'rejected';
                $draft->save();

                return;
            }
            $product = $draft->product_id ? Product::whereVendorId($shop->id)->lockForUpdate()->findOrFail($draft->product_id) : null;
            if ($product && $this->version($product) !== $draft->version) {
                throw ValidationException::withMessages(['product' => 'تغير المنتج. ارفض المسودة وأعد تقديمها. Product changed.']);
            }
            if (! $admin) {
                if (! $product && $draft->kind === 'product') {
                    $data += $request->validate(['initial_price' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99', 'initial_stock' => 'required|integer|min:0|max:4294967295']);
                }
                $draft->payload = $data;
                $draft->stage = 'admin';
                $draft->save();

                return;
            }
            if ($draft->kind === 'category') {
                (new Category)->forceFill(['vendor_id' => $shop->id, 'vendor_type' => $shop->type_id, 'name' => $data['name'], 'description' => $data['description'], 'status_id' => $this->panel->lookupId('pm_categories_status', 'active')])->save();
            } else {
                $data['vendor_id'] = $shop->id;
                $data['product_code'] = $product?->product_code;
                $data['admin_status'] = $this->panel->lookupId('um_admin_status_for_vendor_activities', 'approved');
                $input = $request->duplicate([], $data, [], [], []);
                if ($product) {
                    $this->writer->update($input, $product);
                } else {
                    $product = $this->writer->store($input);
                }
                if (! empty($data['options'])) {
                    $options = $this->validateOptions($data);
                    $variation = $draft->product_id ? $product->variations()->lockForUpdate()->findOrFail($data['variation_id']) : $product->variations()->sole();
                    foreach ($options as $type => $value) {
                        VariationAttribute::updateOrCreate(['variation_id' => $variation->id, 'type_id' => $type], ['value_id' => $value]);
                    }
                }
                if (isset($data['media'])) {
                    $product->media()->create($data['media']);
                }
            }
            $draft->stage = 'published';
            $draft->save();
        });
    }
}
