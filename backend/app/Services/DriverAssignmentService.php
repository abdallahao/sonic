<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DriverAssignmentService
{
    /** @var array<int, string> */
    private const TERMINAL_ORDER_STATUSES = ['delivered', 'cancelled'];

    // The scheduled retry and the ready transition both take the same order lock.
    public function queueForReadyOrder(Order $order): int
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $now = now();
            if ($order->driver_id || (int) $order->last_status !== $this->statusId('ready') ||
                ($order->dispatch_due_at && $order->dispatch_due_at > $now->toDateTimeString())) {
                return 0;
            }
            $expires = $now->copy()->addSeconds(max(1, (int) config('sonic.dispatch.seconds')));
            DB::table('dr_driver_orders_buffering')->where('order_id', $order->id)->where('status', 'pending')
                ->where('expires_at', '<=', $now)->update(['status' => 'expired', 'updated_at' => $now]);
            DB::table('pm_orders')->where('id', $order->id)->update([
                'dispatch_attempts' => $order->dispatch_attempts + 1, 'dispatch_due_at' => $expires,
            ]);
            $pickup = $order->seller?->location;
            $distance = app(DistanceService::class);
            $drivers = $this->eligibleDriversQuery($order)
                ->orderBy('d.id')->get(['d.id', 'd.user_id', 'd.location'])
                ->map(function ($driver) use ($pickup, $distance) {
                    $point = json_decode($driver->location ?? '[]', true);
                    $driver->km = isset($point['lat'],$point['lng'],$pickup['lat'],$pickup['lng'])
                        ? $distance->haversineKm($pickup['lat'], $pickup['lng'], $point['lat'], $point['lng']) : INF;

                    return $driver;
                })->filter(fn ($d) => is_finite($d->km))->sortBy('km')->take(max(1, (int) config('sonic.dispatch.wave_size')));
            if ($order->dispatch_attempts === 2) {
                foreach (User::role('Admin', 'web')->get() as $admin) {
                    OrderStatusNotification::sendOnce($admin->id, 'dispatch_delay', $order->id, 'ready',
                        "Order #{$order->id} needs a driver.", "dispatch:{$order->id}");
                }
            }
            if ($drivers->isEmpty()) {
                return 0;
            }
            $rows = $drivers->map(fn (object $driver): array => [
                'order_id' => $order->id,
                'driver_id' => (int) $driver->id,
                'status' => 'pending', 'expires_at' => $expires,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            // Unique order/driver index makes duplicate and rejected-driver requeues no-ops.
            $inserted = DB::table('dr_driver_orders_buffering')->insertOrIgnore($rows);

            if ($inserted > 0) {
                foreach ($drivers as $driver) {
                    OrderStatusNotification::sendOnce(
                        (int) $driver->user_id,
                        'new_offer',
                        (int) $order->id,
                        'ready',
                        "New delivery offer for order #{$order->id}.",
                        "offer:{$order->id}:{$driver->id}",
                    );
                }
            }

            return $inserted;
        });
    }

    /**
     * Eligible drivers are active, hold a valid license, and have no open assignment.
     */
    public function eligibleDriversQuery(Order $order): Builder
    {
        $query = DB::table('dr_drivers as d')
            ->join('um_users as u', 'u.id', '=', 'd.user_id')
            ->whereNull('d.deleted_at')
            ->whereNull('d.deactivated')->where('d.is_online', true)->where('d.location_updated_at', '>=', now()->subMinutes(config('sonic.dispatch.fresh_minutes')))
            ->whereIn('d.status_id', fn (Builder $status) => $status
                ->select('id')
                ->from('dr_drivers_status')
                ->where('code', 'active'))
            ->where('d.driving_license_no', 'not like', 'PENDING-USER-%')
            ->whereDate('d.driving_license_ended', '>=', now()->toDateString())
            ->whereNotExists(fn (Builder $assignment) => $assignment
                ->selectRaw('1')
                ->from('pm_orders as o')
                ->whereColumn('o.driver_id', 'd.id')
                ->whereNotIn('o.last_status', fn (Builder $terminal) => $terminal
                    ->select('id')
                    ->from('pm_order_status')
                    ->whereIn('code', self::TERMINAL_ORDER_STATUSES)))
            ->whereNotExists(fn (Builder $buffered) => $buffered
                ->selectRaw('1')
                ->from('dr_driver_orders_buffering as b')
                ->whereColumn('b.driver_id', 'd.id')
                ->where('b.order_id', $order->id));

        return $this->whereEligibleUser($query);
    }

    /**
     * Pending offers for a driver whose orders are still ready and unassigned.
     *
     * @return array<int, array<string, mixed>>
     */
    public function requestsForDriver(User $user): array
    {
        $driver = $this->driverForUser($user);
        $this->ensureDriverEligible($driver);

        $readyId = (int) DB::table('pm_order_status')->where('code', 'ready')->value('id');

        return DB::table('dr_driver_orders_buffering as b')
            ->join('pm_orders as o', 'o.id', '=', 'b.order_id')
            ->where('b.driver_id', $driver->id)
            ->where('b.status', 'pending')->where(fn ($q) => $q->whereNull('b.expires_at')->orWhere('b.expires_at', '>', now()))
            ->whereNull('o.driver_id')
            ->where('o.last_status', $readyId)
            ->orderBy('o.id')
            ->get([
                'o.id',
                'o.seller_id',
                'o.location',
                'o.total',
                'o.delivery_fee',
                'o.after_discount',
                'o.order_driver_reach_time',
                'b.created_at', 'b.expires_at',
            ])
            ->map(fn (object $row): array => [
                'order_id' => (int) $row->id,
                'id' => (int) $row->id,
                'status' => 'pending',
                'seller_id' => (int) $row->seller_id,
                'location' => is_string($row->location)
                    ? json_decode($row->location, true)
                    : $row->location,
                'total' => $row->total,
                'delivery_fee' => $row->delivery_fee,
                'after_discount' => $row->after_discount,
                'order_status' => 'ready',
                'order_driver_reach_time' => $row->order_driver_reach_time,
                'offered_at' => $row->created_at, 'expires_at' => $row->expires_at,
            ])
            ->all();
    }

    /**
     * Accept a pending offer, assign the order, close competing offers, and log history.
     *
     * @return array<string, mixed>
     */
    public function accept(User $user, int $orderId): array
    {
        return DB::transaction(function () use ($user, $orderId): array {
            // Lock the driver first so concurrent accepts by one driver serialize.
            $driver = $this->lockDriverForUser($user);
            $this->ensureDriverEligible($driver);

            $order = $this->lockOrder($orderId);
            $offer = $this->lockOffer($orderId, (int) $driver->id);

            $this->ensureOrderReady($order);

            if ($offer->status !== 'pending' || ($offer->expires_at && $offer->expires_at <= now()->toDateTimeString())) {
                $this->conflict('This offer is no longer pending.');
            }

            if ($this->hasActiveAssignment((int) $driver->id)) {
                $this->conflict('You already have an active order.');
            }

            $assignedId = $this->statusId('assigned');
            $now = now();

            DB::table('pm_orders')->where('id', $order->id)->update([
                'driver_id' => $driver->id,
                'last_status' => $assignedId,
                'updated_at' => $now,
            ]);

            DB::table('dr_driver_orders_buffering')->where('id', $offer->id)->update([
                'status' => 'accepted',
                'updated_at' => $now,
            ]);

            // Close offers for this order from other drivers and this driver's other offers.
            DB::table('dr_driver_orders_buffering')
                ->where('order_id', $order->id)
                ->where('id', '!=', $offer->id)
                ->where('status', 'pending')
                ->update(['status' => 'closed', 'updated_at' => $now]);

            DB::table('dr_driver_orders_buffering')
                ->where('driver_id', $driver->id)
                ->where('id', '!=', $offer->id)
                ->where('status', 'pending')
                ->update(['status' => 'closed', 'updated_at' => $now]);

            DB::table('pm_order_state')->insert([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'vendor_id' => $order->seller_id,
                'status_id' => $assignedId,
                'created_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('pm_driver_order_state')->insert([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'status_id' => $assignedId,
                'time' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            OrderStatusNotification::sendOnce(
                (int) $order->buyer_id,
                'assignment',
                (int) $order->id,
                'assigned',
                "A driver was assigned to order #{$order->id}.",
                "assignment:{$order->id}:{$driver->id}",
            );

            return [
                'id' => (int) $order->id,
                'buyer_id' => (int) $order->buyer_id,
                'seller_id' => (int) $order->seller_id,
                'driver_id' => (int) $driver->id,
                'address_book_id' => (int) $order->address_book_id,
                'location' => is_string($order->location)
                    ? json_decode($order->location, true)
                    : $order->location,
                'total' => $order->total,
                'delivery_fee' => $order->delivery_fee,
                'after_discount' => $order->after_discount,
                'last_status' => $assignedId,
                'order_status' => 'assigned',
                'offer_status' => 'accepted',
                'checkout_status' => $order->checkout_status,
                'idempotency_key' => $order->idempotency_key,
                'order_driver_reach_time' => $order->order_driver_reach_time,
            ];
        });
    }

    /**
     * Reject the authenticated driver's own pending offer only.
     */
    public function reject(User $user, int $orderId): void
    {
        DB::transaction(function () use ($user, $orderId): void {
            $driver = $this->lockDriverForUser($user);
            $this->ensureDriverEligible($driver);

            $order = $this->lockOrder($orderId);
            $offer = $this->lockOffer($orderId, (int) $driver->id);

            $this->ensureOrderReady($order);

            if ($offer->status !== 'pending' || ($offer->expires_at && $offer->expires_at <= now()->toDateTimeString())) {
                $this->conflict('This offer is no longer pending.');
            }

            DB::table('dr_driver_orders_buffering')->where('id', $offer->id)->update([
                'status' => 'rejected',
                'updated_at' => now(),
            ]);
        });
    }

    private function driverForUser(User $user): object
    {
        $driver = DB::table('dr_drivers')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->first();

        if (! $driver) {
            abort(403, 'Driver profile required.');
        }

        return $driver;
    }

    private function lockDriverForUser(User $user): object
    {
        $driver = DB::table('dr_drivers')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (! $driver) {
            abort(403, 'Driver profile required.');
        }

        return $driver;
    }

    private function lockOrder(int $orderId): object
    {
        $order = DB::table('pm_orders')->where('id', $orderId)->lockForUpdate()->first();

        if (! $order) {
            abort(404);
        }

        return $order;
    }

    private function lockOffer(int $orderId, int $driverId): object
    {
        $offer = DB::table('dr_driver_orders_buffering')
            ->where('order_id', $orderId)
            ->where('driver_id', $driverId)
            ->lockForUpdate()
            ->first();

        // Missing offer covers both foreign orders and attempts to reject another driver's offer.
        if (! $offer) {
            abort(404);
        }

        return $offer;
    }

    private function ensureDriverEligible(object $driver): void
    {
        $activeStatusId = (int) DB::table('dr_drivers_status')->where('code', 'active')->value('id');
        $licenseValid = ! str_starts_with(strtoupper($driver->driving_license_no), 'PENDING-USER-')
            && $driver->driving_license_ended !== null
            && $driver->driving_license_ended >= now()->toDateString();
        $userEligible = $this->whereEligibleUser(
            DB::table('um_users as u')->where('u.id', $driver->user_id)
        )->exists();

        if (! $driver->is_online || ! $driver->location_updated_at || $driver->location_updated_at < now()->subMinutes(config('sonic.dispatch.fresh_minutes'))->toDateTimeString() || $driver->deleted_at !== null
            || $driver->deactivated !== null
            || (int) $driver->status_id !== $activeStatusId
            || ! $licenseValid
            || ! $userEligible) {
            abort(403, 'You are not eligible to take orders.');
        }
    }

    /**
     * Link must be an active, non-deleted, verified user holding the web Driver role.
     */
    private function whereEligibleUser(Builder $query, string $alias = 'u'): Builder
    {
        $userMorph = (new User)->getMorphClass();

        return $query
            ->whereNull("{$alias}.deleted_at")
            ->whereIn("{$alias}.status_id", fn (Builder $status) => $status
                ->select('id')
                ->from('um_users_status')
                ->where('code', 'active'))
            ->whereNotNull("{$alias}.mobile_verified_at")
            ->whereExists(fn (Builder $role) => $role
                ->selectRaw('1')
                ->from('um_model_has_roles as mr')
                ->join('um_roles as r', 'r.id', '=', 'mr.role_id')
                ->whereColumn('mr.model_id', "{$alias}.id")
                ->where('mr.model_type', $userMorph)
                ->where('r.name', 'Driver')
                ->where('r.guard_name', 'web'));
    }

    private function ensureOrderReady(object $order): void
    {
        $readyId = (int) DB::table('pm_order_status')->where('code', 'ready')->value('id');

        if ((int) $order->last_status !== $readyId || $order->driver_id !== null) {
            $this->conflict('The order is not ready for assignment.');
        }
    }

    private function hasActiveAssignment(int $driverId): bool
    {
        return DB::table('pm_orders as o')
            ->where('o.driver_id', $driverId)
            ->whereNotIn('o.last_status', fn (Builder $terminal) => $terminal
                ->select('id')
                ->from('pm_order_status')
                ->whereIn('code', self::TERMINAL_ORDER_STATUSES))
            ->exists();
    }

    private function statusId(string $code): int
    {
        $id = (int) DB::table('pm_order_status')->where('code', $code)->value('id');

        if ($id <= 0) {
            throw new RuntimeException("Missing order status seed: {$code}");
        }

        return $id;
    }

    private function conflict(string $message): never
    {
        throw ValidationException::withMessages([
            'order' => [$message],
        ]);
    }
}
