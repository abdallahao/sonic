<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminContactPanelTest extends TestCase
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

    private function createContact(array $overrides = []): int
    {
        return DB::table('cms_contact_us')->insertGetId(array_merge([
            'email' => 'buyer@example.test',
            'mobile_no' => null,
            'content' => 'Need help with my order.',
            'reply_msg' => null,
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_contact_routes(): void
    {
        $contactId = $this->createContact();

        $this->get(route('dash.contacts.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000900']);

        $this->actingAs($vendor, 'web')
            ->get(route('dash.contacts.index'))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.contacts.edit', ['contact' => $contactId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.contacts.update', ['contact' => $contactId]), [
                'reply_msg' => 'Forbidden reply',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('cms_contact_us', [
            'id' => $contactId,
            'reply_msg' => null,
            'is_read' => false,
        ]);
    }

    public function test_index_and_form_are_bilingual_and_escape_message_content(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000910']);
        $contactId = $this->createContact([
            'email' => 'sender@example.test',
            'content' => "<script>alert('contact')</script>",
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.contacts.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('رسائل التواصل')
            ->assertSee('sender@example.test')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('contact')</script>", false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.contacts.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Contacts')
            ->assertSee('Incoming messages')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('contact')</script>", false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.contacts.edit', ['contact' => $contactId]))
            ->assertOk()
            ->assertSee('الرد على الرسالة')
            ->assertSee('name="reply_msg"', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('contact')</script>", false);

        $this->assertDatabaseHas('cms_contact_us', [
            'id' => $contactId,
            'is_read' => true,
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.contacts.edit', ['contact' => $contactId]))
            ->assertOk()
            ->assertSee('Reply to message')
            ->assertSee('Send reply')
            ->assertSee('name="reply_msg"', false);
    }

    public function test_admin_reply_persists_reply_msg_and_marks_message_read(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000920']);
        $contactId = $this->createContact([
            'mobile_no' => '0599000921',
            'email' => null,
            'is_read' => false,
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('dash.contacts.update', ['contact' => $contactId]), [
                'reply_msg' => 'We will call you shortly.',
            ])
            ->assertRedirect(route('dash.contacts.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cms_contact_us', [
            'id' => $contactId,
            'reply_msg' => 'We will call you shortly.',
            'is_read' => true,
        ]);

        $this->actingAs($admin, 'web')
            ->from(route('dash.contacts.edit', ['contact' => $contactId]))
            ->put(route('dash.contacts.update', ['contact' => $contactId]), [
                'reply_msg' => '',
            ])
            ->assertRedirect(route('dash.contacts.edit', ['contact' => $contactId]))
            ->assertSessionHasErrors('reply_msg');

        $this->assertDatabaseHas('cms_contact_us', [
            'id' => $contactId,
            'reply_msg' => 'We will call you shortly.',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dash.contacts.edit', ['contact' => 999999]))
            ->assertNotFound();
    }
}
