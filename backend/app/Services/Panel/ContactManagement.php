<?php

namespace App\Services\Panel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ContactManagement
{
    public function __construct(private readonly PanelContext $panel) {}

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        return [
            'contacts' => PanelTable::page(DB::table('cms_contact_us')->orderByDesc('id'), ['email', 'mobile_no', 'content', 'reply_msg'], ['read' => 'is_read']),
        ];
    }

    public function edit(Request $request, string $contact): array
    {
        $this->panel->authorizeAdmin($request);
        $item = $this->findContact($contact);

        // Opening the form counts as reading the incoming message.
        if (! $item->is_read) {
            DB::table('cms_contact_us')->where('id', $item->id)->update([
                'is_read' => true,
                'updated_at' => now(),
            ]);
            $item->is_read = true;
        }

        return [
            'contact' => $item,
        ];
    }

    public function update(object $item, array $data): void
    {
        DB::table('cms_contact_us')->where('id', $item->id)->update([
            'reply_msg' => $data['reply_msg'],
            'is_read' => true,
            'updated_at' => now(),
        ]);
    }

    public function findContact(string $id): object
    {
        $row = ctype_digit($id)
            ? DB::table('cms_contact_us')->where('id', (int) $id)->first()
            : null;

        abort_if($row === null, 404);

        return $row;
    }
}
