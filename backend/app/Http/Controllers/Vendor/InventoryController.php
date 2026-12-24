<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(private readonly PanelContext $panel) {}

    public function index(Request $request): View
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);
        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $request->validate([
            'q' => 'nullable|string|max:150',
            'stock' => 'nullable|in:all,low,out',
            'per_page' => 'nullable|in:10,25,50,100',
        ]);

        $query = DB::table('pm_products as p')
            ->leftJoin('pm_product_variations as pv', function ($join): void {
                $join->on('pv.product_id', '=', 'p.id')->whereNull('pv.deleted_at');
            })
            ->join('vn_vendors as v', 'v.id', '=', 'p.vendor_id')
            ->leftJoin('core_currencies as cur', 'cur.id', '=', 'p.currency_id')
            ->whereNull('p.deleted_at')
            ->whereNull('v.deleted_at')
            ->select([
                'pv.id',
                'p.id as product_id',
                'pv.price',
                'pv.quantity',
                'pv.updated_at',
                'p.product_code',
                'p.name as product_name',
                'v.company_name as vendor_name',
                'cur.code as currency_code',
            ])
            ->orderByRaw('CASE WHEN pv.id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('pv.quantity')
            ->orderBy('p.name');

        if (! $isAdmin) {
            $query->where('p.vendor_id', $ownVendor->id);
        }

        $q = trim((string) ($data['q'] ?? ''));
        if ($q !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(function ($group) use ($like): void {
                $group->whereRaw("p.name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("p.product_code LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("v.company_name LIKE ? ESCAPE '!'", [$like]);
            });
        }

        $stockFilter = $data['stock'] ?? 'all';
        if ($stockFilter === 'out') {
            $query->whereNotNull('pv.id')->where('pv.quantity', '<=', 0);
        } elseif ($stockFilter === 'low') {
            $query->whereNotNull('pv.id')->where('pv.quantity', '>', 0)->where('pv.quantity', '<=', 5);
        }

        $rows = $query->paginate((int) ($data['per_page'] ?? 25))->withQueryString();

        // Batch-load option labels without N+1 queries.
        $labelsByVar = [];
        $varIds = $rows->pluck('id')->filter()->values()->all();
        if ($varIds !== []) {
            $attrs = DB::table('pm_product_variation_attributes as va')
                ->join('pm_product_attribute_type_values as av', 'av.id', '=', 'va.value_id')
                ->whereIn('va.variation_id', $varIds)
                ->get(['va.variation_id', 'av.name']);
            foreach ($attrs as $attr) {
                $labelsByVar[$attr->variation_id][] = (string) $attr->name;
            }
        }

        return view('vendor.inventory.index', [
            'rows' => $rows,
            'labelsByVar' => $labelsByVar,
            'isAdmin' => $isAdmin,
            'stockFilter' => $stockFilter,
        ]);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);
        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $request->validate([
            'quantities' => ['required_without:prices', 'nullable', 'array', 'max:200'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'prices' => ['required_without:quantities', 'nullable', 'array', 'max:200'],
            'prices.*' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
        ]);

        $submittedQty = is_array($data['quantities'] ?? null) ? $data['quantities'] : [];
        $submittedPrices = is_array($data['prices'] ?? null) ? $data['prices'] : [];

        $previousQty = [];
        $previousPrices = [];
        $updated = 0;

        DB::transaction(function () use ($submittedQty, $submittedPrices, $isAdmin, $ownVendor, &$previousQty, &$previousPrices, &$updated): void {
            $ids = array_values(array_unique(array_merge(
                array_map('intval', array_keys($submittedQty)),
                array_map('intval', array_keys($submittedPrices))
            )));
            sort($ids);
            if ($ids === []) {
                return;
            }

            $query = DB::table('pm_product_variations as pv')
                ->join('pm_products as p', 'p.id', '=', 'pv.product_id')
                ->whereIn('pv.id', $ids)
                ->whereNull('p.deleted_at');

            if (! $isAdmin) {
                $query->where('p.vendor_id', $ownVendor->id);
            }

            $locked = $query->lockForUpdate()->get(['pv.id', 'pv.quantity', 'pv.price']);
            abort_if($locked->count() !== count($ids), 403);

            foreach ($locked as $row) {
                $changes = [];

                if (array_key_exists($row->id, $submittedQty)) {
                    $newQty = (int) $submittedQty[$row->id];
                    if ((int) $row->quantity !== $newQty) {
                        $previousQty[$row->id] = (int) $row->quantity;
                        $changes['quantity'] = $newQty;
                    }
                }

                if (array_key_exists($row->id, $submittedPrices)) {
                    $newPrice = number_format((float) $submittedPrices[$row->id], 2, '.', '');
                    $oldPrice = number_format((float) $row->price, 2, '.', '');
                    if ($oldPrice !== $newPrice) {
                        $previousPrices[$row->id] = $oldPrice;
                        $changes['price'] = $newPrice;
                    }
                }

                if ($changes !== []) {
                    $changes['updated_at'] = now();
                    DB::table('pm_product_variations')->where('id', $row->id)->update($changes);
                    $updated++;
                }
            }
        });

        $isAr = $this->panel->isArabic();
        if ($updated === 0) {
            return back()->with('status', $isAr ? 'لا توجد تغييرات لحفظها.' : 'No changes to save.');
        }

        $token = Str::random(24);
        session()->put('inventory.undo.'.$token, [
            'user_id' => $user->getAuthIdentifier(),
            'quantities' => $previousQty,
            'prices' => $previousPrices,
            'expires_at' => now()->addSeconds(60)->timestamp,
        ]);

        return back()
            ->with('status', $isAr ? "تم تحديث {$updated} خيار بنجاح." : "Updated {$updated} variation(s).")
            ->with('undo', [
                'url' => route('dash.inventory.undo', ['token' => $token]),
                'label' => $isAr ? 'تراجع' : 'Undo',
            ]);
    }

    public function undo(Request $request): RedirectResponse
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);
        abort_if(! $isAdmin && $ownVendor === null, 403);

        $token = (string) $request->validate(['token' => 'required|string|max:64'])['token'];
        $snapshot = session()->pull('inventory.undo.'.$token);
        $isAr = $this->panel->isArabic();

        if (! is_array($snapshot) || ($snapshot['user_id'] ?? null) !== $user->getAuthIdentifier() || now()->timestamp > (int) ($snapshot['expires_at'] ?? 0)) {
            return back()->withErrors(['undo' => $isAr ? 'انتهت مهلة التراجع.' : 'Undo window expired.']);
        }

        $quantities = is_array($snapshot['quantities'] ?? null) ? $snapshot['quantities'] : [];
        $prices = is_array($snapshot['prices'] ?? null) ? $snapshot['prices'] : [];
        if ($quantities === [] && $prices === []) {
            return back();
        }

        DB::transaction(function () use ($quantities, $prices, $isAdmin, $ownVendor): void {
            $ids = array_values(array_unique(array_merge(
                array_map('intval', array_keys($quantities)),
                array_map('intval', array_keys($prices))
            )));
            sort($ids);
            $query = DB::table('pm_product_variations as pv')
                ->join('pm_products as p', 'p.id', '=', 'pv.product_id')
                ->whereIn('pv.id', $ids)
                ->whereNull('p.deleted_at');
            if (! $isAdmin) {
                $query->where('p.vendor_id', $ownVendor->id);
            }
            $locked = $query->lockForUpdate()->get(['pv.id']);
            foreach ($locked as $row) {
                $updates = ['updated_at' => now()];
                if (array_key_exists($row->id, $quantities)) {
                    $updates['quantity'] = (int) $quantities[$row->id];
                }
                if (array_key_exists($row->id, $prices)) {
                    $updates['price'] = number_format((float) $prices[$row->id], 2, '.', '');
                }
                DB::table('pm_product_variations')->where('id', $row->id)->update($updates);
            }
        });

        return back()->with('status', $isAr ? 'تم التراجع واستعادة الأسعار والكميات السابقة.' : 'Reverted to previous prices and stock quantities.');
    }
}
