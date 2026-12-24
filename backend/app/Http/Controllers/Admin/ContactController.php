<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\ContactManagement;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(private readonly ContactManagement $management, private readonly PanelContext $panel) {}

    public function index(Request $request): View
    {
        return view('admin.contacts.index', $this->management->index($request));
    }

    public function edit(Request $request, string $contact): View
    {
        return view('admin.contacts.form', $this->management->edit($request, $contact));
    }

    public function update(Request $request, string $contact): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $item = $this->management->findContact($contact);

        $data = $request->validate([
            'reply_msg' => ['required', 'string', 'max:65000'],
        ], [
            'reply_msg.required' => $this->isArabic() ? 'نص الرد مطلوب.' : 'The reply is required.',
            'reply_msg.string' => $this->isArabic() ? 'نص الرد غير صالح.' : 'The reply is invalid.',
            'reply_msg.max' => $this->isArabic() ? 'نص الرد طويل جداً.' : 'The reply is too long.',
        ]);

        $this->management->update($item, $data);

        return redirect()->route('dash.contacts.index')->with('status', $this->isArabic()
            ? 'تم إرسال الرد بنجاح.'
            : 'Reply saved successfully.');
    }

    private function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }
}
