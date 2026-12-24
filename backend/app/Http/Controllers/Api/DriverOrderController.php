<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DriverAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverOrderController extends Controller
{
    public function index(Request $request, DriverAssignmentService $assignments): JsonResponse
    {
        $this->ensureDriver($request);

        return response()->json([
            'data' => $assignments->requestsForDriver($request->user()),
        ]);
    }

    public function accept(Request $request, int $order, DriverAssignmentService $assignments): JsonResponse
    {
        $this->ensureDriver($request);

        return response()->json($assignments->accept($request->user(), $order));
    }

    public function reject(Request $request, int $order, DriverAssignmentService $assignments): JsonResponse
    {
        $this->ensureDriver($request);

        $assignments->reject($request->user(), $order);

        return response()->json([
            'order_id' => $order,
            'status' => 'rejected',
        ]);
    }

    private function ensureDriver(Request $request): void
    {
        abort_unless($request->user()->hasRole('Driver', 'web'), 403, 'Driver role required.');
    }
}
