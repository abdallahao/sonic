<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\VendorIndexRequest;
use App\Http\Resources\VendorResource;
use App\Models\Vendor;
use App\Services\DistanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class VendorController extends Controller
{
    public function index(VendorIndexRequest $request, DistanceService $distance): JsonResponse
    {
        $data = $request->validated();

        $perPage = (int) ($data['per_page'] ?? 15);
        $query = $this->activeVendors();

        if (($name = trim((string) ($data['name'] ?? ''))) !== '') {
            $query->where('company_name', 'like', '%'.$name.'%');
        }

        if (! isset($data['lat'], $data['lng'])) {
            $paginator = $query->orderBy('id')->paginate($perPage)->withQueryString();
            $paginator->through(fn (Vendor $vendor): array => $this->present($vendor));

            return response()->json($paginator);
        }

        $lat = (float) $data['lat'];
        $lng = (float) $data['lng'];

        // Distance filtering is per-vendor, so candidates are ranked before pagination.
        $rows = $query->get()
            ->map(function (Vendor $vendor) use ($distance, $lat, $lng): ?array {
                $location = $vendor->location;

                if (! is_array($location) || ! is_numeric($location['lat'] ?? null) || ! is_numeric($location['lng'] ?? null)) {
                    return null;
                }

                $distanceKm = $distance->haversineKm($lat, $lng, (float) $location['lat'], (float) $location['lng']);

                if ($distanceKm > (float) $vendor->maximum_distance) {
                    return null;
                }

                return ['vendor' => $vendor, 'distance_km' => $distanceKm];
            })
            ->filter()
            ->sortBy('distance_km')
            ->values();

        $page = max(1, (int) $request->input('page', 1));

        $items = $rows->forPage($page, $perPage)
            ->map(fn (array $row): array => $this->present($row['vendor'], $row['distance_km']))
            ->values();

        return response()->json(new LengthAwarePaginator(
            $items,
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        ));
    }

    public function show(Vendor $vendor): JsonResponse
    {
        $vendor = $this->activeVendors()->whereKey($vendor->getKey())->firstOrFail();

        return response()->json($this->present($vendor));
    }

    private function activeVendors(): Builder
    {
        return Vendor::active()->with('media');
    }

    private function present(Vendor $vendor, ?float $distanceKm = null): array
    {
        $payload = (new VendorResource($vendor))->resolve();
        if ($distanceKm !== null) {
            $payload['distance_km'] = round($distanceKm, 2);
        }

        return $payload;
    }
}
