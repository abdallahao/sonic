<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\OrderStatusNotification;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaymentService
{
    /**
     * @return array<string, mixed>
     */
    public function start(User $buyer, int $orderId): array
    {
        return DB::transaction(function () use ($buyer, $orderId): array {
            $order = $this->lockOwnedOrder((int) $buyer->id, $orderId);

            if (! $this->awaitingPayment($order) || $this->expired($order)) {
                throw ValidationException::withMessages([
                    'order' => ['This order is not awaiting payment.'],
                ]);
            }

            // Match confirm's lock order. A retry gets a fresh signed URL for the same payment.
            $pending = DB::table('pm_payments')
                ->where('order_id', $order->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($pending) {
                if ($pending->provider !== 'sandbox' || $this->cents($pending->amount) !== $this->cents($order->after_discount)) {
                    throw ValidationException::withMessages([
                        'order' => ['The existing payment cannot be reused.'],
                    ]);
                }

                return $this->presentPayment($pending);
            }

            $now = now();
            $paymentId = DB::table('pm_payments')->insertGetId([
                'order_id' => $order->id,
                'provider' => 'sandbox',
                'transaction_reference' => 'SBX-'.Str::upper((string) Str::uuid()),
                'status' => 'pending',
                'amount' => $order->after_discount,
                'currency_id' => $this->currencyId((int) $order->id),
                'paid_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $this->presentPayment(DB::table('pm_payments')->find($paymentId));
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function confirm(
        User $buyer,
        int $orderId,
        string $reference,
        int|float|string $amount,
        bool $failed = false,
    ): array {
        return DB::transaction(function () use ($buyer, $orderId, $reference, $amount, $failed): array {
            // Lock order before payment so concurrent confirmations serialize consistently.
            $order = $this->lockOwnedOrder((int) $buyer->id, $orderId);

            $payment = DB::table('pm_payments')
                ->where('order_id', $order->id)
                ->where('provider', 'sandbox')
                ->where('transaction_reference', $reference)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                throw ValidationException::withMessages([
                    'reference' => ['The payment reference does not match this order.'],
                ]);
            }

            $expectedCents = $this->cents($order->after_discount);

            if ($this->cents($amount) !== $expectedCents || $this->cents($payment->amount) !== $expectedCents) {
                throw ValidationException::withMessages([
                    'amount' => ['The payment amount does not match this order.'],
                ]);
            }

            // Completed transactions replay their result without touching stock, discounts, or history.
            if (in_array($payment->status, ['paid', 'failed'], true)) {
                return $this->presentResult($payment, $order);
            }

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'reference' => ['This payment cannot be confirmed.'],
                ]);
            }

            if (! $this->awaitingPayment($order) || $this->expired($order)) {
                throw ValidationException::withMessages([
                    'order' => ['This order is no longer awaiting payment.'],
                ]);
            }

            $now = now();

            if ($failed) {
                $this->release($order, 'payment_failed', $now);
                $payment->status = 'failed';
                $payment->paid_at = null;
            } else {
                $this->pay($order, $payment, (int) $buyer->id, $now);
            }

            return $this->presentResult($payment, $order);
        });
    }

    private function pay(object $order, object $payment, int $buyerId, mixed $now): void
    {
        $paidId = $this->statusId('paid');

        DB::table('pm_payments')->where('id', $payment->id)->update([
            'status' => 'paid',
            'paid_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('pm_orders')->where('id', $order->id)->update([
            'last_status' => $paidId,
            'checkout_status' => 'paid',
            'updated_at' => $now,
        ]);

        $this->recordHistory($order, $paidId, $buyerId, $now);

        OrderStatusNotification::sendOnce(
            $buyerId,
            'payment',
            (int) $order->id,
            'paid',
            "Payment confirmed for order #{$order->id}.",
            "payment:{$order->id}:paid",
        );

        $payment->status = 'paid';
        $payment->paid_at = $now;
        $order->last_status = $paidId;
        $order->checkout_status = 'paid';
    }

    private function awaitingPayment(object $order): bool
    {
        return $order->checkout_status === 'pending' && $this->statusCode((int) $order->last_status) === 'pending_payment';
    }

    private function expired(object $order): bool
    {
        return $order->expires_at !== null && Carbon::parse($order->expires_at)->lte(now());
    }

    public function cancel(User $buyer, int $orderId): void
    {
        DB::transaction(function () use ($buyer, $orderId) {
            $order = $this->lockOwnedOrder((int) $buyer->id, $orderId);
            if ($order->checkout_status === 'cancelled') {
                return;
            }
            if (! $this->awaitingPayment($order)) {
                throw ValidationException::withMessages(['order' => ['Only an unpaid order may be cancelled.']]);
            }
            $this->release($order, $this->expired($order) ? 'expired' : 'buyer', now());
        }, 3);
    }

    public function expire(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $order = DB::table('pm_orders')->where('id', $orderId)->lockForUpdate()->first();
            if (! $order || ! $this->awaitingPayment($order) || ! $this->expired($order)) {
                return false;
            }
            $this->release($order, 'expired', now());

            return true;
        }, 3);
    }

    // Called only after rechecking the locked order. Lock attempts before inventory.
    private function release(object $order, string $reason, mixed $now): void
    {
        $failed = $reason === 'payment_failed';
        $attempts = DB::table('pm_payments')->where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
        foreach ($attempts as $attempt) {
            if ($attempt->status === 'paid' || ($attempt->status === 'pending' && $attempt->provider !== 'sandbox')) {
                throw ValidationException::withMessages(['order' => ['Payment reconciliation is required.']]);
            }
        }
        DB::table('pm_payments')->where('order_id', $order->id)->where('status', 'pending')
            ->update(['status' => $failed ? 'failed' : 'cancelled', 'updated_at' => $now]);

        $details = DB::table('pm_order_details')
            ->where('order_id', $order->id)
            ->orderBy('variation_id')
            ->get(['variation_id', 'quantity']);

        $variationIds = $details->pluck('variation_id')->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all();

        if ($variationIds !== []) {
            DB::table('pm_product_variations')
                ->whereIn('id', $variationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
        }

        foreach ($details as $detail) {
            DB::table('pm_product_variations')
                ->where('id', $detail->variation_id)
                ->increment('quantity', (int) $detail->quantity, ['updated_at' => $now]);
        }

        // Usage is computed from these rows, so deleting them releases the discount exactly once.
        DB::table('um_user_coupons')->where('order_id', $order->id)->delete();
        DB::table('um_user_offers')->where('order_id', $order->id)->delete();

        $cancelledId = $this->statusId('cancelled');

        DB::table('pm_orders')->where('id', $order->id)->update([
            'last_status' => $cancelledId, 'checkout_status' => 'cancelled', 'cancelled_at' => $now,
            'cancellation_reason' => $reason, 'updated_at' => $now,
        ]);
        $this->recordHistory($order, $cancelledId, (int) $order->buyer_id, $now);
        OrderStatusNotification::sendOnce(
            (int) $order->buyer_id, $failed ? 'payment' : 'order', (int) $order->id,
            $failed ? 'failed' : 'cancelled',
            $failed ? "Payment failed for order #{$order->id}." : "Order #{$order->id} cancelled.",
            $failed ? "payment:{$order->id}:failed" : "order:{$order->id}:cancelled",
            ['reason' => $reason],
        );

        $order->last_status = $cancelledId;
        $order->checkout_status = 'cancelled';
    }

    private function lockOwnedOrder(int $buyerId, int $orderId): object
    {
        $order = DB::table('pm_orders')
            ->where('id', $orderId)
            ->where('buyer_id', $buyerId)
            ->lockForUpdate()
            ->first();

        // Hide other buyers' orders behind a 404.
        abort_if(! $order, 404);

        return $order;
    }

    private function currencyId(int $orderId): int
    {
        $currencyId = (int) DB::table('pm_order_details as d')
            ->join('pm_products as p', 'p.id', '=', 'd.product_id')
            ->where('d.order_id', $orderId)
            ->orderBy('d.id')
            ->value('p.currency_id');

        if ($currencyId > 0) {
            return $currencyId;
        }

        $fallback = (int) DB::table('core_currencies')->where('code', 'ILS')->value('id');

        if ($fallback <= 0) {
            throw new RuntimeException('Missing ILS currency seed.');
        }

        return $fallback;
    }

    private function statusId(string $code): int
    {
        $id = (int) DB::table('pm_order_status')->where('code', $code)->value('id');

        if ($id <= 0) {
            throw new RuntimeException("Missing order status seed: {$code}");
        }

        return $id;
    }

    private function statusCode(int $statusId): string
    {
        return (string) DB::table('pm_order_status')->where('id', $statusId)->value('code');
    }

    private function recordHistory(object $order, int $statusId, int $buyerId, mixed $now): void
    {
        DB::table('pm_order_state')->insert([
            'order_id' => $order->id,
            'driver_id' => $order->driver_id,
            'vendor_id' => $order->seller_id,
            'status_id' => $statusId,
            'created_by' => $buyerId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentResult(object $payment, object $order): array
    {
        $orderStatus = $this->statusCode((int) $order->last_status);

        return array_merge($this->presentPayment($payment), [
            'order_status' => $orderStatus,
            'checkout_status' => $order->checkout_status,
            'order' => [
                'id' => (int) $order->id,
                'buyer_id' => (int) $order->buyer_id,
                'seller_id' => (int) $order->seller_id,
                'last_status' => (int) $order->last_status,
                'order_status' => $orderStatus,
                'checkout_status' => $order->checkout_status,
                'after_discount' => $this->money($order->after_discount),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPayment(object $payment): array
    {
        $paidAt = $payment->paid_at;

        if ($paidAt instanceof \DateTimeInterface) {
            $paidAt = $paidAt->format('Y-m-d H:i:s');
        }

        return [
            'id' => (int) $payment->id,
            'order_id' => (int) $payment->order_id,
            'provider' => $payment->provider,
            'transaction_reference' => $payment->transaction_reference,
            'reference' => $payment->transaction_reference,
            'status' => $payment->status,
            'amount' => $this->money($payment->amount),
            'currency_id' => (int) $payment->currency_id,
            'paid_at' => $paidAt,
        ];
    }

    private function money(mixed $value): string
    {
        return Money::format(Money::cents($value));
    }

    private function cents(mixed $value): int
    {
        return Money::cents($value);
    }
}
