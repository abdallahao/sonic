<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrackingResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    /** @var array<int, string> */
    private const ACTIVE_DELIVERY_STATUSES = ['assigned', 'picked_up', 'on_the_way'];

    public function show(Request $request, int $order): JsonResponse
    {
        $record = Order::visibleTo($request->user())
            ->with(['driver', 'status'])
            ->findOrFail($order);

        $status = (string) ($record->status?->code ?? '');
        $active = in_array($status, self::ACTIVE_DELIVERY_STATUSES, true);

        // Coordinates are exposed only while the assigned driver is delivering this order.
        $location = null;

        if ($active && $record->driver !== null && is_array($record->driver->location)) {
            $driverLocation = $record->driver->location;

            if (is_numeric($driverLocation['lat'] ?? null) && is_numeric($driverLocation['lng'] ?? null)) {
                $location = [
                    'lat' => (float) $driverLocation['lat'],
                    'lng' => (float) $driverLocation['lng'],
                ];
            }
        }

        $response = response()->json((new TrackingResource([
            'order_id' => (int) $record->id,
            'order_status' => $status,
            'driver_id' => $record->driver_id !== null ? (int) $record->driver_id : null,
            'driver_location' => $location,
        ]))->resolve($request));
        $response->setPrivate()->setEtag(hash('sha256', $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
