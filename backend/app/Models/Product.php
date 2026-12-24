<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasImages;
    use SoftDeletes;

    /** @var string */
    protected $table = 'pm_products';

    /** @var array<int, string> */
    protected $fillable = ['product_code', 'name', 'description', 'category_id', 'vendor_id', 'currency_id', 'status_id', 'admin_status', 'deactivated'];

    protected function casts(): array
    {
        return ['percentage_of_rating' => 'decimal:2', 'number_of_raters' => 'integer', 'currency_id' => 'integer', 'vendor_id' => 'integer', 'category_id' => 'integer', 'status_id' => 'integer', 'admin_status' => 'integer'];
    }

    public function scopeCatalog(Builder $query): Builder
    {
        $viewer = auth('sanctum')->user();
        $query->select('pm_products.*')->addSelect(['currency_code' => DB::table('core_currencies')->select('code')->whereColumn('id', 'pm_products.currency_id')])
            ->with(['variations.options', 'variations.media', 'media', 'category', 'vendor']);
        if ($viewer) {
            $query->addSelect(['favorited' => DB::table('um_favorites')->selectRaw('1')->where('user_id', $viewer->id)->whereColumn('product_id', 'pm_products.id')->limit(1)]);
        }

        return $query;
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class, 'product_id');
    }

    // Public catalog requires every owning record active and admin approval.
    public function scopeVisible(Builder $query): Builder
    {
        return $query
            ->whereNull('deactivated')
            ->whereIn('status_id', fn ($status) => $status
                ->select('id')
                ->from('pm_products_status')
                ->where('code', 'active'))
            ->whereIn('admin_status', fn ($status) => $status
                ->select('id')
                ->from('um_admin_status_for_vendor_activities')
                ->where('code', 'approved'))
            ->whereHas('vendor', function (Builder $vendor): void {
                $vendor
                    ->whereNull('deactivated')
                    ->whereIn('status_id', fn ($status) => $status
                        ->select('id')
                        ->from('vn_vendors_status')
                        ->where('code', 'active'))
                    ->whereIn('type_id', fn ($type) => $type
                        ->select('id')
                        ->from('vn_types_of_vendors')
                        ->where('is_active', true));
            })
            ->whereHas('category', function (Builder $category): void {
                $category->whereIn('status_id', fn ($status) => $status
                    ->select('id')
                    ->from('pm_categories_status')
                    ->where('code', 'active'));
            });
    }
}
