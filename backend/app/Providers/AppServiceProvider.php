<?php

namespace App\Providers;

use App\Support\Phone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('identity', function ($request) {
            $phone = $request->input('mobile_no');
            $scope = $request->path().':';
            $limits = [Limit::perMinute(5)->by($scope.'ip:'.$request->ip())];
            if (is_string($phone) && $phone !== '') {
                $limits[] = Limit::perMinute(5)->by($scope.'number:'.hash('sha256', Phone::normalized($phone)));
            }

            return $limits;
        });
        RateLimiter::for('checkout', fn ($request) => Limit::perMinute(20)->by($request->user()->id));
    }
}
