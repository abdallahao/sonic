<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class DashboardNavigationTest extends TestCase
{
    use BuildsCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function panelUser(string $role, string $status = 'active', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => 'password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', $status)->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    /**
     * @return list<string>
     */
    private function sidebarNavHrefs(string $html): array
    {
        $this->assertSame(1, preg_match('/<nav\b[^>]*\bclass="side-nav"[^>]*>.*?<\/nav>/s', $html, $nav));
        preg_match_all('/href="([^"]+)"/', $nav[0], $matches);

        return array_values(array_unique($matches[1]));
    }

    public function test_guest_root_shows_login_for_arabic_and_english(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('name="mobile_no"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('تسجيل الدخول');

        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('name="mobile_no"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('Sign in');
    }

    public function test_active_admin_and_vendor_see_only_role_navigation_and_links_resolve(): void
    {
        $common = ['dashboard', 'account', 'dash.drafts.index', 'dash.storeCategories', 'dash.inventory.index'];
        $adminRoutes = array_merge($common, [
            'dash.users.index',
            'dash.roles.index',
            'dash.permissions.index',
            'dash.vendors.index',
            'dash.drivers.index',
            'dash.lookups.index',
            'dash.cms.index',
            'dash.contacts.index',
            'dash.sms.index',
            'dash.settings.index',
            'dash.categories.index',
            'dash.attributes.index',
            'dash.variations.index',
            'dash.branches.index',
            'dash.coupons.index',
            'dash.offers.index',
            'dash.ads.index',
            'dash.approvals.index',
            'dash.products.index',
            'dash.orders.index',
        ]);
        $vendorRoutes = array_merge($common, [
            'dash.variations.index',
            'dash.branches.index',
            'dash.coupons.index',
            'dash.offers.index',
            'dash.ads.index',
            'dash.products.index',
            'dash.orders.index',
            'dash.fulfillment.index',
        ]);

        $cases = [
            ['Admin', 'ar', $adminRoutes, 'مدير', 'المستخدمون', 'التجهيز والتوصيل'],
            ['Admin', 'en', $adminRoutes, 'Admin', 'Users', 'Fulfillment'],
            ['Vendor', 'ar', $vendorRoutes, 'تاجر', 'المنتجات', 'المستخدمون'],
            ['Vendor', 'en', $vendorRoutes, 'Vendor', 'Products', 'Users'],
        ];

        foreach ($cases as $index => [$role, $locale, $expectedRoutes, $roleLabel, $visibleLabel, $hiddenLabel]) {
            $user = $this->panelUser($role, 'active', [
                'full_name' => $role.' Nav',
                'mobile_no' => '059200000'.$index,
            ]);

            if ($role === 'Vendor') {
                $this->actingAs($user, 'web')->get(route('dashboard'))
                    ->assertDontSee(route('dash.storeCategories'), false)
                    ->assertDontSee(route('dash.inventory.index'), false);
                $this->createVendor($user);
            }

            $this->actingAs($user, 'web')->withSession(['locale' => $locale]);

            $this->get('/')->assertRedirect(route('dashboard'));

            $expectedHrefs = array_map(fn (string $name): string => route($name), $expectedRoutes);

            $response = $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('sonic.js')
                ->assertSee('aria-labelledby="confirm-message"', false)
                ->assertSee($roleLabel)
                ->assertSee($visibleLabel)
                ->assertDontSee($hiddenLabel);

            $html = $response->getContent();
            $hrefs = $this->sidebarNavHrefs($html);

            $this->assertEqualsCanonicalizing($expectedHrefs, array_values($hrefs));

            if ($role === 'Admin') {
                $this->assertNotContains(route('dash.fulfillment.index'), $hrefs);
            } else {
                $this->assertContains(route('dash.fulfillment.index'), $hrefs);
            }

            foreach ($hrefs as $href) {
                $this->get($href)->assertOk();
            }

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_inactive_user_can_logout(): void
    {
        $inactive = $this->panelUser('Admin', 'inactive');
        $suspended = $this->panelUser('Admin', 'suspended', ['mobile_no' => '0593000001']);
        $rolelessNoStatus = User::factory()->create();
        $rolelessNoStatus->forceFill(['status_id' => null])->save();

        foreach ([$inactive, $suspended, $rolelessNoStatus] as $user) {
            $this->actingAs($user, 'web')
                ->post(route('logout'))
                ->assertRedirect(route('login'));

            $this->assertGuest();
        }
    }
}
