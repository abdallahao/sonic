<?php

namespace App\Services;

use App\Enums\OrderStage;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderStatusService
{
    public function __construct(
        private readonly DriverAssignmentService $driverAssignments,
    ) {}

    public function transition(Order $order, User $user, string $code): Order
    {
        $code = trim($code);

        return DB::transaction(function () use ($order, $user, $code): Order {
            // Re-read under lock so concurrent transitions cannot both pass the same step.
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $flows = $this->flowsFor($locked, $user);

            if ($flows === []) {
                abort(403, 'You cannot update this order.');
            }

            $current = (string) DB::table('pm_order_status')
                ->where('id', $locked->last_status)
                ->value('code');

            $isDriver = false;
            $allowed = false;

            foreach ($flows as $flow) {
                if (OrderStage::tryFrom($current)?->next($flow)?->value === $code) {
                    $allowed = true;
                    $isDriver = $flow;
                    break;
                }
            }

            if (! $allowed) {
                throw ValidationException::withMessages([
                    'status' => ['This status transition is not allowed.'],
                ]);
            }

            $statusId = (int) DB::table('pm_order_status')->where('code', $code)->value('id');

            if ($statusId <= 0) {
                throw new RuntimeException("Missing order status seed: {$code}");
            }

            $now = now();

            DB::table('pm_orders')->where('id', $locked->id)->update([
                'last_status' => $statusId,
                'updated_at' => $now,
            ]);

            DB::table('pm_order_state')->insert([
                'order_id' => $locked->id,
                'driver_id' => $locked->driver_id,
                'vendor_id' => $locked->seller_id,
                'status_id' => $statusId,
                'created_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($isDriver) {
                DB::table('pm_driver_order_state')->insert([
                    'order_id' => $locked->id,
                    'driver_id' => $locked->driver_id,
                    'status_id' => $statusId,
                    'time' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Ready orders enter the driver buffering queue in the same transaction.
            if ($code === 'ready') {
                $this->driverAssignments->queueForReadyOrder($locked);
            }

            OrderStatusNotification::sendOnce(
                (int) $locked->buyer_id,
                'status',
                (int) $locked->id,
                $code,
                "Order #{$locked->id} status changed to {$code}.",
                "status:{$locked->id}:{$code}",
            );

            return $locked->fresh(['details', 'status']);
        });
    }

    /**
     * @return list<bool> True for driver transitions, false for vendor transitions.
     */
    private function flowsFor(Order $order, User $user): array
    {
        if ($user->hasRole('Admin', 'web')) {
            return [false];
        }

        $flows = [];

        if ($user->hasRole('Vendor', 'web') && DB::table('vn_vendors')
            ->where('id', $order->seller_id)
            ->where('user_id', $user->id)
            ->exists()) {
            $flows[] = false;
        }

        if ($user->hasRole('Driver', 'web') && $order->driver_id !== null && DB::table('dr_drivers')
            ->where('id', $order->driver_id)
            ->where('user_id', $user->id)
            ->exists()) {
            $flows[] = true;
        }

        return $flows;
    }
}
