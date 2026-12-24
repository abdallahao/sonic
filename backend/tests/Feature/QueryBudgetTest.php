<?php

namespace Tests\Feature;

use App\Services\CouponService;
use App\Services\DriverReportService;
use App\Services\OfferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class QueryBudgetTest extends TestCase
{
    use BuildsCatalog, RefreshDatabase;

    public function test_catalog_lists_and_driver_totals_use_bounded_queries(): void
    {
        $this->seedCatalog();
        $vendor = $this->createVendor();
        DB::enableQueryLog();
        try {
            DB::flushQueryLog();
            app(CouponService::class)->availableForVendor($vendor->id);
            $this->assertCount(1, DB::getQueryLog());
            DB::flushQueryLog();
            app(OfferService::class)->availableForVendor($vendor->id);
            $this->assertCount(2, DB::getQueryLog());
            DB::flushQueryLog();
            app(DriverReportService::class)->totals(1);
            $this->assertCount(1, DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }
}
