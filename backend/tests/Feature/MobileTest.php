<?php

namespace Tests\Feature;

use App\Contracts\PushSender;
use App\Exceptions\InvalidDeviceToken;
use App\Jobs\SendPush;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class MobileTest extends TestCase
{
    use BuildsCatalog,RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_home_catalog_and_public_configuration_exclude_secrets(): void
    {
        $vendor = $this->createVendor();
        $this->createVariation($this->createProduct($vendor));
        $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('products.0.currency', 'ILS')->assertJsonPath('products.0.in_stock', true)->assertJsonPath('products.0.variations.0.price_decimal', '10.00')->assertJsonMissingPath('vendors.0.user_id');
        $catalog = $this->getJson('/api/v1/products?min_price=5&in_stock=1&sort=price_asc')->assertOk()->assertJsonCount(1, 'data')->assertHeader('ETag');
        $this->getJson('/api/v1/products?min_price=5&in_stock=1&sort=price_asc', ['If-None-Match' => $catalog->headers->get('ETag')])->assertStatus(304);
        $this->getJson('/api/v1/public/offers?vendor_id='.$vendor->id)->assertOk();
        $this->getJson('/api/v1/config')->assertOk()->assertJsonPath('push_enabled', false)->assertJsonMissingPath('app_key');
        $this->getJson('/api/v1/pages/unknown')->assertNotFound();
    }

    public function test_sessions_devices_and_soft_closure_are_scoped_to_current_buyer(): void
    {
        $user = $this->createBuyer();
        $user->assignRole('User');
        $other = $this->createBuyer()->createToken('other');
        $this->withToken($user->createToken('phone')->plainTextToken);
        $this->deleteJson('/api/v1/sessions/'.$other->accessToken->id)->assertNotFound();
        $this->getJson('/api/v1/sessions')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.token');
        $token = str_repeat('x', 30);
        $this->postJson('/api/v1/devices', ['platform' => 'android', 'token' => $token])->assertNoContent();
        $this->assertNotSame($token, DB::table('device_tokens')->value('token'));
        $this->deleteJson('/api/v1/account', ['password' => 'invalid', 'confirm' => true])->assertUnprocessable();
        $this->deleteJson('/api/v1/account', ['password' => 'password', 'confirm' => true])->assertNoContent();
        $this->assertSoftDeleted('um_users', ['id' => $user->id]);
        $this->assertDatabaseCount('device_tokens', 0);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_guest_merge_rolls_back_on_invalid_line_and_can_be_cleared(): void
    {
        $buyer = $this->createBuyer();
        $this->withToken($buyer->createToken('phone')->plainTextToken);
        $v = $this->createVariation($this->createProduct($this->createVendor()));
        $line = ['variation_id' => $v->id, 'quantity' => 2];
        $this->postJson('/api/v1/cart/merge', ['items' => [$line, ['variation_id' => 99999, 'quantity' => 1]]])->assertUnprocessable();
        $this->assertDatabaseCount('pm_cart_items', 0);
        $this->postJson('/api/v1/cart/merge', ['items' => [$line]])->assertOk()->assertJsonPath('total_decimal', '20.00');
        $this->deleteJson('/api/v1/cart')->assertOk()->assertJsonCount(0, 'items');
        $this->getJson('/api/v1/addresses?per_page=1')->assertHeader('X-Total', '0');
        $this->getJson('/api/v1/orders?per_page=101')->assertUnprocessable();
        $this->patchJson('/api/v1/notifications/read-all')->assertOk();
        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('unread_count', 0);
    }

    public function test_permanent_push_rejection_only_removes_the_affected_registration(): void
    {
        $user = $this->createBuyer();
        $this->withToken($user->createToken('phone')->plainTextToken);
        $this->postJson('/api/v1/devices', ['platform' => 'ios', 'token' => bin2hex(random_bytes(24))])->assertNoContent();
        $sender = $this->createMock(PushSender::class);
        $sender->expects($this->once())->method('send')->willThrowException(new InvalidDeviceToken);
        (new SendPush($user->id, 'notice'))->handle($sender);
        $this->assertDatabaseCount('device_tokens', 0);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }
}
