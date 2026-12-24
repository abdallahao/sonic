<?php

namespace App\Services\Panel;

use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BranchRules
{
    public static function lock(?int ...$ids): void
    {
        Vendor::whereKey(array_values(array_filter($ids)))->orderBy('id')->lockForUpdate()->get();
    }

    public static function reconcile(?int $parentId, ?int $preferred = null, bool $requireActive = true): void
    {
        if (! $parentId) {
            return;
        }
        $parent = Vendor::lockForUpdate()->findOrFail($parentId);
        $branches = Vendor::where('parent_id', $parentId)->orderByDesc('is_primary')->orderBy('id')->lockForUpdate()->get();
        $active = Vendor::active()->where('parent_id', $parentId)->lockForUpdate()->pluck('id');
        if ($requireActive && ! $parent->parent_id && $parent->deactivated === null && $active->isEmpty()) {
            throw ValidationException::withMessages(['status_id' => app()->getLocale() === 'ar' ? 'يلزم فرع فعّال واحد على الأقل للمتجر النشط.' : 'An active store requires at least one active branch.']);
        }
        $eligible = $active->isEmpty() ? $branches : $branches->whereIn('id', $active);
        $primary = $eligible->firstWhere('id', $preferred) ?? $eligible->first();
        foreach ($branches as $branch) {
            if ($branch->is_primary !== ($branch->id === $primary?->id)) {
                $branch->forceFill(['is_primary' => $branch->id === $primary?->id])->save();
            }
        }
    }

    public static function remove(Vendor $branch): void
    {
        self::lock($branch->parent_id, $branch->id);
        $branch = Vendor::lockForUpdate()->findOrFail($branch->id);
        $required = $branch->deactivated === null;
        Vendor::where('parent_id', $branch->id)->update(['parent_id' => null, 'is_primary' => false, 'deactivated' => now(), 'status_id' => DB::table('vn_vendors_status')->where('code', 'inactive')->value('id')]);
        $branch->delete();
        self::reconcile($branch->parent_id, null, $required);
    }

    public static function protectedIds()
    {
        return Vendor::active()->whereIn('parent_id', Vendor::active()->whereNull('parent_id')->select('id'))->groupBy('parent_id')->havingRaw('COUNT(*)=1')->selectRaw('MIN(id) as protected_id')->get()->pluck('protected_id');
    }
}
