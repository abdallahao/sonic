<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpirePending extends Command
{
    protected $signature = 'orders:expire-pending';

    protected $description = 'Release expired unpaid orders in bounded batches';

    public function handle(PaymentService $payments): int
    {
        $blocked = 0;
        DB::table('pm_orders')->select('id')->where('checkout_status', 'pending')->where('expires_at', '<=', now())
            ->chunkById(100, function ($orders) use ($payments, &$blocked) {
                foreach ($orders as $order) {
                    try {
                        $payments->expire($order->id);
                    } catch (ValidationException) {
                        $this->warn("Order {$order->id} requires reconciliation.");
                        $blocked++;
                    }
                }
            });

        return $blocked ? self::FAILURE : self::SUCCESS;
    }
}
