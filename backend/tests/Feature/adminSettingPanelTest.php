<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminSettingPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activeUser(string $role = 'Admin', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => 'password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    private function createCountry(string $name = 'Jordan'): int
    {
        return DB::table('core_countries')->insertGetId([
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createProvince(int $countryId, string $name = 'Amman'): int
    {
        return DB::table('core_country_provinces')->insertGetId([
            'country_id' => $countryId,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCurrency(string $code = 'USD', string $name = 'US Dollar', string $symbol = '$'): int
    {
        return DB::table('core_currencies')->insertGetId([
            'code' => $code,
            'name' => $name,
            'symbol' => $symbol,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_setting_routes(): void
    {
        $countryId = $this->createCountry('Protected State');
        $provinceId = $this->createProvince($countryId, 'Protected Province');
        $currencyId = $this->createCurrency();

        $this->get(route('dash.settings.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599001000']);

        $this->actingAs($vendor, 'web')
            ->get(route('dash.settings.index'))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.settings.create', ['type' => 'countries']))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.settings.store', ['type' => 'countries']), ['name' => 'Forbidden Country'])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.settings.edit', ['type' => 'countries', 'setting' => $countryId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.settings.update', ['type' => 'countries', 'setting' => $countryId]), [
                'name' => 'Changed',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'countries', 'setting' => $countryId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.settings.store', ['type' => 'provinces']), [
                'country_id' => $countryId,
                'name' => 'Forbidden Province',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'provinces', 'setting' => $provinceId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.settings.update', ['type' => 'currencies', 'setting' => $currencyId]), [
                'code' => 'EUR',
                'name' => 'Euro',
                'symbol' => '€',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'currencies', 'setting' => $currencyId]))
            ->assertForbidden();

        $this->assertDatabaseHas('core_countries', ['id' => $countryId, 'name' => 'Protected State', 'deleted_at' => null]);
        $this->assertDatabaseHas('core_country_provinces', ['id' => $provinceId, 'name' => 'Protected Province', 'deleted_at' => null]);
        $this->assertDatabaseHas('core_currencies', ['id' => $currencyId, 'code' => 'USD', 'deleted_at' => null]);
        $this->assertDatabaseMissing('core_countries', ['name' => 'Forbidden Country']);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001010']);
        $countryId = $this->createCountry('Jordan');
        $provinceId = $this->createProvince($countryId, 'Amman');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.settings.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الإعدادات الأساسية')
            ->assertSee('Jordan')
            ->assertSee('Amman')
            ->assertSee('ILS');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.settings.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Core settings')
            ->assertSee('Countries')
            ->assertSee('Provinces')
            ->assertSee('Currencies')
            ->assertSee('Jordan')
            ->assertSee('Amman')
            ->assertSee('ILS');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.settings.create', ['type' => 'countries']))
            ->assertOk()
            ->assertSee('إضافة الدولة')
            ->assertSee('name="name"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.settings.create', ['type' => 'provinces']))
            ->assertOk()
            ->assertSee('Add Province')
            ->assertSee('name="country_id"', false)
            ->assertSee('name="name"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.settings.create', ['type' => 'currencies']))
            ->assertOk()
            ->assertSee('Add Currency')
            ->assertSee('name="code"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="symbol"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.settings.edit', ['type' => 'provinces', 'setting' => $provinceId]))
            ->assertOk()
            ->assertSee('Edit Province')
            ->assertSee('name="country_id"', false)
            ->assertSee('Amman');
    }

    public function test_admin_creates_updates_and_deletes_countries_provinces_and_currencies(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001020']);

        // Countries CRUD.
        $this->actingAs($admin, 'web')
            ->post(route('dash.settings.store', ['type' => 'countries']), ['name' => 'Jordan'])
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $country = DB::table('core_countries')->where('name', 'Jordan')->first();
        $this->assertNotNull($country);

        $this->actingAs($admin, 'web')
            ->put(route('dash.settings.update', ['type' => 'countries', 'setting' => $country->id]), [
                'name' => 'Hashemite Kingdom',
            ])
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseHas('core_countries', ['id' => $country->id, 'name' => 'Hashemite Kingdom']);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'countries', 'setting' => $country->id]))
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $this->assertSoftDeleted('core_countries', ['id' => $country->id]);

        // Provinces CRUD.
        $countryId = $this->createCountry('Palestine');
        $this->actingAs($admin, 'web')
            ->post(route('dash.settings.store', ['type' => 'provinces']), [
                'country_id' => $countryId,
                'name' => 'Ramallah',
            ])
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $province = DB::table('core_country_provinces')->where('name', 'Ramallah')->first();
        $this->assertNotNull($province);
        $this->assertSame($countryId, (int) $province->country_id);

        $this->actingAs($admin, 'web')
            ->put(route('dash.settings.update', ['type' => 'provinces', 'setting' => $province->id]), [
                'country_id' => $countryId,
                'name' => 'Al-Bireh',
            ])
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseHas('core_country_provinces', [
            'id' => $province->id,
            'country_id' => $countryId,
            'name' => 'Al-Bireh',
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'provinces', 'setting' => $province->id]))
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $this->assertSoftDeleted('core_country_provinces', ['id' => $province->id]);

        // Currencies CRUD.
        $this->actingAs($admin, 'web')
            ->post(route('dash.settings.store', ['type' => 'currencies']), [
                'code' => 'USD',
                'name' => 'US Dollar',
                'symbol' => '$',
            ])
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $currency = DB::table('core_currencies')->where('code', 'USD')->first();
        $this->assertNotNull($currency);

        $this->actingAs($admin, 'web')
            ->put(route('dash.settings.update', ['type' => 'currencies', 'setting' => $currency->id]), [
                'code' => 'EUR',
                'name' => 'Euro',
                'symbol' => '€',
            ])
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseHas('core_currencies', [
            'id' => $currency->id,
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'currencies', 'setting' => $currency->id]))
            ->assertRedirect(route('dash.settings.index'))
            ->assertSessionHas('status');
        $this->assertSoftDeleted('core_currencies', ['id' => $currency->id]);

        // Singular aliases resolve to the same allowlisted types.
        $this->actingAs($admin, 'web')
            ->post(route('dash.settings.store', ['type' => 'country']), ['name' => 'Lebanon'])
            ->assertRedirect(route('dash.settings.index'));
        $this->assertDatabaseHas('core_countries', ['name' => 'Lebanon']);
    }

    public function test_referenced_records_are_protected_from_deletion(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001030']);

        // Country referenced by an active province.
        $countryId = $this->createCountry('Referenced Country');
        $provinceId = $this->createProvince($countryId, 'Referenced Province');
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'countries', 'setting' => $countryId]))
            ->assertForbidden();
        $this->assertDatabaseHas('core_countries', ['id' => $countryId, 'deleted_at' => null]);

        // Province referenced by a user.
        DB::table('um_users')->where('id', $admin->id)->update(['province_id' => $provinceId]);
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'provinces', 'setting' => $provinceId]))
            ->assertForbidden();
        $this->assertDatabaseHas('core_country_provinces', ['id' => $provinceId, 'deleted_at' => null]);

        // Seeded currency is protected even without product/payment references.
        $ilsId = DB::table('core_currencies')->where('code', 'ILS')->value('id');
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'currencies', 'setting' => $ilsId]))
            ->assertForbidden();
        $this->assertDatabaseHas('core_currencies', ['id' => $ilsId, 'code' => 'ILS', 'deleted_at' => null]);

        // Non-seeded currency referenced by a product.
        $currencyId = $this->createCurrency('USD');
        $vendorId = DB::table('vn_vendors')->insertGetId([
            'company_name' => 'Reference Vendor',
            'description' => 'Vendor used to hold a product reference',
            'location' => json_encode(['lat' => 31.95, 'lng' => 35.91]),
            'maximum_distance' => 5,
            'starting_time' => '08:00:00',
            'closing_time' => '22:00:00',
            'parent_id' => null,
            'user_id' => $admin->id,
            'type_id' => DB::table('vn_types_of_vendors')->where('code', 'restaurant')->value('id'),
            'status_id' => DB::table('vn_vendors_status')->where('code', 'active')->value('id'),
            'deactivated' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $categoryId = DB::table('pm_categories')->insertGetId([
            'name' => 'Reference Category',
            'description' => 'Category used to hold a product reference',
            'parent_id' => null,
            'vendor_type' => DB::table('vn_types_of_vendors')->where('code', 'restaurant')->value('id'),
            'status_id' => DB::table('pm_categories_status')->where('code', 'active')->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pm_products')->insert([
            'product_code' => 'REF-PROD-1',
            'name' => 'Reference Product',
            'description' => 'Product that references a currency',
            'category_id' => $categoryId,
            'vendor_id' => $vendorId,
            'currency_id' => $currencyId,
            'status_id' => DB::table('pm_products_status')->where('code', 'active')->value('id'),
            'admin_status' => DB::table('um_admin_status_for_vendor_activities')->where('code', 'approved')->value('id'),
            'deactivated' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'currencies', 'setting' => $currencyId]))
            ->assertForbidden();
        $this->assertDatabaseHas('core_currencies', ['id' => $currencyId, 'code' => 'USD', 'deleted_at' => null]);

        // Soft-deleted provinces no longer protect a country.
        $freeCountryId = $this->createCountry('Free Country');
        $freeProvinceId = $this->createProvince($freeCountryId, 'Free Province');
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'provinces', 'setting' => $freeProvinceId]))
            ->assertRedirect(route('dash.settings.index'));
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'countries', 'setting' => $freeCountryId]))
            ->assertRedirect(route('dash.settings.index'));
        $this->assertSoftDeleted('core_countries', ['id' => $freeCountryId]);
    }

    public function test_unknown_types_invalid_ids_and_invalid_inputs_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001040']);
        $countryId = $this->createCountry('Jordan');
        $provinceId = $this->createProvince($countryId, 'Amman');
        $ilsId = DB::table('core_currencies')->where('code', 'ILS')->value('id');

        // Non-allowlisted setting types and malformed ids behave as not found.
        foreach ([
            route('dash.settings.create', ['type' => 'users']),
            route('dash.settings.edit', ['type' => 'um_users', 'setting' => $admin->id]),
        ] as $url) {
            $this->actingAs($admin, 'web')->get($url)->assertNotFound();
        }
        $this->actingAs($admin, 'web')
            ->post(route('dash.settings.store', ['type' => 'sqlite_master']), ['name' => 'Nope'])
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->put(route('dash.settings.update', ['type' => 'pm_products', 'setting' => $admin->id]), ['name' => 'Nope'])
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'um_users', 'setting' => $admin->id]))
            ->assertNotFound();

        $this->actingAs($admin, 'web')
            ->get(route('dash.settings.edit', ['type' => 'countries', 'setting' => 'abc']))
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->put(route('dash.settings.update', ['type' => 'countries', 'setting' => 999999]), ['name' => 'Ghost'])
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->delete(route('dash.settings.destroy', ['type' => 'provinces', 'setting' => 'abc']))
            ->assertNotFound();

        // Country validation: required, unique among active rows, invalid id.
        $createCountryUrl = route('dash.settings.create', ['type' => 'countries']);
        $this->actingAs($admin, 'web')
            ->from($createCountryUrl)
            ->post(route('dash.settings.store', ['type' => 'countries']), ['name' => ''])
            ->assertRedirect($createCountryUrl)
            ->assertSessionHasErrors('name');
        $this->actingAs($admin, 'web')
            ->from($createCountryUrl)
            ->post(route('dash.settings.store', ['type' => 'countries']), ['name' => 'Jordan'])
            ->assertRedirect($createCountryUrl)
            ->assertSessionHasErrors('name');

        // Province validation: missing/deleted country and duplicate within same country.
        $createProvinceUrl = route('dash.settings.create', ['type' => 'provinces']);
        $this->actingAs($admin, 'web')
            ->from($createProvinceUrl)
            ->post(route('dash.settings.store', ['type' => 'provinces']), [
                'country_id' => 999999,
                'name' => 'Orphan',
            ])
            ->assertRedirect($createProvinceUrl)
            ->assertSessionHasErrors('country_id');
        $this->actingAs($admin, 'web')
            ->from($createProvinceUrl)
            ->post(route('dash.settings.store', ['type' => 'provinces']), [
                'country_id' => $countryId,
                'name' => 'Amman',
            ])
            ->assertRedirect($createProvinceUrl)
            ->assertSessionHasErrors('name');

        // Currency validation: code format, duplicates, and seeded code rename lock.
        $createCurrencyUrl = route('dash.settings.create', ['type' => 'currencies']);
        foreach (['us', 'usd', 'US1'] as $badCode) {
            $this->actingAs($admin, 'web')
                ->from($createCurrencyUrl)
                ->post(route('dash.settings.store', ['type' => 'currencies']), [
                    'code' => $badCode,
                    'name' => 'Bad Currency',
                    'symbol' => 'X',
                ])
                ->assertRedirect($createCurrencyUrl)
                ->assertSessionHasErrors('code');
        }
        $this->actingAs($admin, 'web')
            ->from($createCurrencyUrl)
            ->post(route('dash.settings.store', ['type' => 'currencies']), [
                'code' => 'ILS',
                'name' => 'Duplicate Currency',
                'symbol' => '₪',
            ])
            ->assertRedirect($createCurrencyUrl)
            ->assertSessionHasErrors('code');

        $editIlsUrl = route('dash.settings.edit', ['type' => 'currencies', 'setting' => $ilsId]);
        $this->actingAs($admin, 'web')
            ->from($editIlsUrl)
            ->put(route('dash.settings.update', ['type' => 'currencies', 'setting' => $ilsId]), [
                'code' => 'USD',
                'name' => 'Renamed Seed',
                'symbol' => '₪',
            ])
            ->assertRedirect($editIlsUrl)
            ->assertSessionHasErrors('code');
        $this->assertDatabaseHas('core_currencies', ['id' => $ilsId, 'code' => 'ILS', 'name' => 'Israeli New Shekel']);

        // Seeded currency name/symbol stay editable while code remains locked.
        $this->actingAs($admin, 'web')
            ->put(route('dash.settings.update', ['type' => 'currencies', 'setting' => $ilsId]), [
                'code' => 'ILS',
                'name' => 'Israeli Shekel',
                'symbol' => '₪',
            ])
            ->assertRedirect(route('dash.settings.index'));
        $this->assertDatabaseHas('core_currencies', ['id' => $ilsId, 'code' => 'ILS', 'name' => 'Israeli Shekel']);

        $this->assertDatabaseCount('core_countries', 1);
        $this->assertDatabaseCount('core_country_provinces', 1);
        $this->assertDatabaseCount('core_currencies', 1);
    }
}
