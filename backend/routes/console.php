<?php

use App\Models\Order;
use App\Models\Otp;
use App\Services\DriverAssignmentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sonic:local-otp {userId} {purpose}', function () {
    if (! app()->environment('local') || ! $this->input->isInteractive() || ! ctype_digit($this->argument('userId'))) {
        return 1;
    }

    $otp = Otp::query()
        ->where('user_id', $this->argument('userId'))
        ->where('purpose', $this->argument('purpose'))
        ->whereNull('verified_at')
        ->where('expires_at', '>', now())
        ->latest('id')->first();

    if (! $otp || ! ($message = Cache::store('file')->pull("local-otp:{$otp->id}"))) {
        return 1;
    }

    $code = Crypt::decryptString($message);
    if (! Hash::check($code, $otp->code_hash)) {
        return 1;
    }

    $this->line($code);

    return 0;
})->purpose('Read a local verification message for register or reset');

Schedule::command('orders:expire-pending')->everyMinute()->withoutOverlapping(10);

Artisan::command('orders:dispatch-ready', function (DriverAssignmentService $dispatch) {
    Order::query()->whereNull('driver_id')->whereHas('status', fn ($q) => $q->where('code', 'ready'))
        ->where(fn ($q) => $q->whereNull('dispatch_due_at')->orWhere('dispatch_due_at', '<=', now()))
        ->chunkById(100, function ($orders) use ($dispatch) {
            foreach ($orders as $order) {
                $dispatch->queueForReadyOrder($order);
            }
        });
})->purpose('Retry ready orders and expire unanswered offers');
Schedule::command('orders:dispatch-ready')->everyFifteenSeconds()->withoutOverlapping(5);

Schedule::command('sanctum:prune-expired --hours=24')->daily();
