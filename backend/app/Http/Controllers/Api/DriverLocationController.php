<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverLocationController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->hasRole('Driver', 'web'), 403, 'Driver role required.');

        // Resolve the driver from the token so the payload cannot target another driver.
        $driver = Driver::query()->where('user_id', $user->id)->first();

        abort_unless($driver, 403, 'Driver profile required.');

        $data = $request->validate([
            'is_online' => ['sometimes', 'boolean'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $location = [
            'lat' => (float) $data['lat'],
            'lng' => (float) $data['lng'],
        ];

        $driver->location = $location;
        $driver->is_online = $data['is_online'] ?? true;
        $driver->last_seen_at = now();
        $driver->location_updated_at = now();
        $driver->save();

        return response()->json([
            'driver_id' => (int) $driver->id,
            'location' => $location,
        ]);
    }
}
