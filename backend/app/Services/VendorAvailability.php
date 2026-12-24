<?php

namespace App\Services;

use App\Models\Vendor;
use Illuminate\Validation\ValidationException;

class VendorAvailability
{
    public function __construct(private DistanceService $distance) {}

    public function open(string $start, string $end, string $at): bool
    {
        $start = substr($start, 0, 5);
        $end = substr($end, 0, 5);
        $at = substr($at, 0, 5);

        return $start === $end || ($start < $end ? $at >= $start && $at < $end : $at >= $start || $at < $end);
    }

    public function delivery(int $vendorId, ?array $location = null): int
    {
        $vendor = Vendor::query()->find($vendorId);
        if (! $vendor || ! $this->open($vendor->starting_time, $vendor->closing_time, now(config('sonic.business_timezone'))->format('H:i'))) {
            throw ValidationException::withMessages(['vendor' => ['vendor_closed']]);
        }
        $fee = max(0, (int) config('sonic.local.default_delivery_cents'));
        if ($location === null) {
            return $fee;
        }
        foreach ([$vendor->location, $location] as $point) {
            if (! is_numeric($point['lat'] ?? null) || ! is_numeric($point['lng'] ?? null) || abs($point['lat']) > 90 || abs($point['lng']) > 180) {
                throw ValidationException::withMessages(['address_book_id' => ['invalid_location']]);
            }
        }
        $km = $this->distance->haversineKm($vendor->location['lat'], $vendor->location['lng'], $location['lat'], $location['lng']);
        if ($km > (float) $vendor->maximum_distance) {
            throw ValidationException::withMessages(['address_book_id' => ['out_of_range']]);
        }

        return $fee + (int) round($km * max(0, (int) config('sonic.local.per_km_cents')));
    }
}
