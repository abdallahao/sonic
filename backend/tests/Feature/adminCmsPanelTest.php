<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminCmsPanelTest extends TestCase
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

    private function createTerm(array $overrides = []): int
    {
        return DB::table('cms_cms_terms')->insertGetId(array_merge([
            'type' => 'terms',
            'content' => '<p>Seeded terms</p>',
            'content_text' => 'Seeded terms',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function createSocialLink(array $overrides = []): int
    {
        return DB::table('cms_social_media_links')->insertGetId(array_merge([
            'type' => 'facebook',
            'content' => 'https://facebook.com/sonic',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_cms_routes(): void
    {
        $termId = $this->createTerm();
        $linkId = $this->createSocialLink();

        $this->get(route('dash.cms.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000800']);

        $this->actingAs($vendor, 'web')
            ->get(route('dash.cms.index'))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.cms.create', ['table' => 'cms_cms_terms']))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.cms.store', ['table' => 'cms_cms_terms']), [
                'type' => 'terms',
                'content' => 'Forbidden content',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.cms.edit', ['table' => 'cms_cms_terms', 'id' => $termId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.cms.update', ['table' => 'cms_cms_terms', 'id' => $termId]), [
                'type' => 'terms',
                'content' => 'Changed',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.cms.destroy', ['table' => 'cms_cms_terms', 'id' => $termId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.cms.store', ['table' => 'cms_social_media_links']), [
                'type' => 'facebook',
                'content' => 'https://example.com/forbidden',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.cms.destroy', ['table' => 'cms_social_media_links', 'id' => $linkId]))
            ->assertForbidden();

        $this->assertDatabaseHas('cms_cms_terms', ['id' => $termId, 'content' => '<p>Seeded terms</p>']);
        $this->assertDatabaseHas('cms_social_media_links', ['id' => $linkId]);
        $this->assertDatabaseMissing('cms_cms_terms', ['content' => 'Forbidden content']);
    }

    public function test_index_and_forms_are_bilingual_ar_en_and_escape_content(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000810']);
        $termId = $this->createTerm([
            'content' => "<script>alert('term')</script>",
            'content_text' => 'alert term',
        ]);
        $linkId = $this->createSocialLink([
            'type' => 'instagram',
            'content' => 'https://instagram.com/sonic',
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.cms.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('المحتوى')
            ->assertSee('الشروط والأحكام')
            ->assertSee('روابط التواصل الاجتماعي')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('term')</script>", false)
            ->assertSee('https://instagram.com/sonic');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.cms.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('CMS')
            ->assertSee('Terms and conditions')
            ->assertSee('Social media links')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('term')</script>", false)
            ->assertSee('https://instagram.com/sonic');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.cms.create', ['table' => 'cms_cms_terms']))
            ->assertOk()
            ->assertSee('إضافة عنصر للمحتوى')
            ->assertSee('name="type"', false)
            ->assertSee('name="content"', false)
            ->assertSee('name="content_text"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.cms.edit', ['table' => 'cms_cms_terms', 'id' => $termId]))
            ->assertOk()
            ->assertSee('Edit CMS item')
            ->assertSee('name="type"', false)
            ->assertSee('name="content"', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('term')</script>", false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.cms.edit', ['table' => 'cms_social_media_links', 'id' => $linkId]))
            ->assertOk()
            ->assertSee('Edit CMS item')
            ->assertSee('name="content"', false)
            ->assertSee('https://instagram.com/sonic')
            ->assertDontSee('name="content_text"', false);
    }

    public function test_admin_creates_updates_and_deletes_terms_and_social_links(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000820']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.cms.store', ['table' => 'cms_cms_terms']), [
                'type' => 'terms',
                'content' => '<p>Welcome</p>',
                'content_text' => 'Welcome',
            ])
            ->assertRedirect(route('dash.cms.index'))
            ->assertSessionHas('status');

        $term = DB::table('cms_cms_terms')->where('content', '<p>Welcome</p>')->first();
        $this->assertNotNull($term);
        $this->assertSame('terms', $term->type);
        $this->assertSame('Welcome', $term->content_text);

        $this->actingAs($admin, 'web')
            ->put(route('dash.cms.update', ['table' => 'cms_cms_terms', 'id' => $term->id]), [
                'type' => 'privacy',
                'content' => '<p>Updated</p>',
            ])
            ->assertRedirect(route('dash.cms.index'))
            ->assertSessionHas('status');

        $term = DB::table('cms_cms_terms')->where('id', $term->id)->first();
        $this->assertSame('privacy', $term->type);
        $this->assertSame('<p>Updated</p>', $term->content);
        $this->assertSame('Welcome', $term->content_text);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.cms.destroy', ['table' => 'cms_cms_terms', 'id' => $term->id]))
            ->assertRedirect(route('dash.cms.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('cms_cms_terms', ['id' => $term->id]);

        $this->actingAs($admin, 'web')
            ->post(route('dash.cms.store', ['table' => 'cms_social_media_links']), [
                'type' => 'facebook',
                'content' => 'https://facebook.com/sonic',
            ])
            ->assertRedirect(route('dash.cms.index'))
            ->assertSessionHas('status');

        $link = DB::table('cms_social_media_links')->where('content', 'https://facebook.com/sonic')->first();
        $this->assertNotNull($link);
        $this->assertSame('facebook', $link->type);

        $this->actingAs($admin, 'web')
            ->put(route('dash.cms.update', ['table' => 'cms_social_media_links', 'id' => $link->id]), [
                'type' => 'instagram',
                'content' => 'https://instagram.com/sonic',
            ])
            ->assertRedirect(route('dash.cms.index'))
            ->assertSessionHas('status');

        $link = DB::table('cms_social_media_links')->where('id', $link->id)->first();
        $this->assertSame('instagram', $link->type);
        $this->assertSame('https://instagram.com/sonic', $link->content);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.cms.destroy', ['table' => 'cms_social_media_links', 'id' => $link->id]))
            ->assertRedirect(route('dash.cms.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('cms_social_media_links', ['id' => $link->id]);
    }

    public function test_invalid_links_unknown_tables_and_invalid_ids_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000830']);
        $termId = $this->createTerm();
        $createUrl = route('dash.cms.create', ['table' => 'cms_social_media_links']);

        foreach ([
            "javascript:alert('x')",
            'data:text/html,<script>alert(1)</script>',
            'not-a-link',
            'ftp://example.com/file',
        ] as $badLink) {
            $this->actingAs($admin, 'web')
                ->from($createUrl)
                ->post(route('dash.cms.store', ['table' => 'cms_social_media_links']), [
                    'type' => 'website',
                    'content' => $badLink,
                ])
                ->assertRedirect($createUrl)
                ->assertSessionHasErrors('content');
        }

        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.cms.store', ['table' => 'cms_social_media_links']), [
                'type' => '',
                'content' => '',
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors(['type', 'content']);

        $this->assertDatabaseCount('cms_social_media_links', 0);

        $this->actingAs($admin, 'web')
            ->get(route('dash.cms.create', ['table' => 'cms_contact_us']))
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->post(route('dash.cms.store', ['table' => 'cms_contact_us']), [
                'type' => 'terms',
                'content' => 'Nope',
            ])
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->get(route('dash.cms.edit', ['table' => 'cms_cms_terms', 'id' => 'abc']))
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->get(route('dash.cms.edit', ['table' => 'cms_cms_terms']))
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->put(route('dash.cms.update', ['table' => 'cms_cms_terms', 'id' => $termId]), [
                'type' => '',
                'content' => '',
            ])
            ->assertSessionHasErrors(['type', 'content']);
        $this->actingAs($admin, 'web')
            ->delete(route('dash.cms.destroy', ['table' => 'cms_cms_terms', 'id' => 'abc']))
            ->assertNotFound();

        $this->assertDatabaseHas('cms_cms_terms', ['id' => $termId]);
    }
}
