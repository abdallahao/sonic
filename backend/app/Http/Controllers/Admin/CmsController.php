<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\CmsManagement;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmsController extends Controller
{
    public function __construct(private readonly CmsManagement $management, private readonly PanelContext $panel) {}

    // Only these CMS tables are reachable; route segments never reach SQL directly.

    private const ALIASES = [
        'terms' => 'cms_cms_terms',
        'cms_terms' => 'cms_cms_terms',
        'social' => 'cms_social_media_links',
        'social_links' => 'cms_social_media_links',
        'social-links' => 'cms_social_media_links',
        'links' => 'cms_social_media_links',
    ];

    public function index(Request $request): View
    {
        return view('admin.cms.index', $this->management->index($request));
    }

    public function create(Request $request, string $table): View
    {
        $this->panel->authorizeAdmin($request);
        $table = $this->resolveTable($table);

        return view('admin.cms.form', [
            'table' => $table,
            'item' => (object) [
                'id' => null,
                'type' => '',
                'content' => '',
                'content_text' => null,
            ],
        ]);
    }

    public function store(Request $request, string $table): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $table = $this->resolveTable($table);

        $values = $this->validatedValues($request, $table);
        $now = now();
        $values['created_at'] = $now;
        $values['updated_at'] = $now;

        $this->management->store($table, $values);

        return redirect()->route('dash.cms.index')->with('status', $this->savedMessage($table, true));
    }

    public function edit(Request $request, string $table, ?string $id = null): View
    {
        $this->panel->authorizeAdmin($request);
        $table = $this->resolveTable($table);

        return view('admin.cms.form', [
            'table' => $table,
            'item' => $this->management->findItem($table, $this->resolveId($request, $id)),
        ]);
    }

    public function update(Request $request, string $table, ?string $id = null): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $table = $this->resolveTable($table);
        $item = $this->management->findItem($table, $this->resolveId($request, $id));

        $values = $this->validatedValues($request, $table, $item);
        $values['updated_at'] = now();

        $this->management->update($table, $item, $values);

        return redirect()->route('dash.cms.index')->with('status', $this->savedMessage($table, false));
    }

    public function destroy(Request $request, string $table, ?string $id = null): RedirectResponse
    {
        $this->panel->authorizeAdmin($request);
        $table = $this->resolveTable($table);
        $item = $this->management->findItem($table, $this->resolveId($request, $id));

        $this->management->destroy($table, $item);

        return redirect()->route('dash.cms.index')->with('status', $this->isArabic()
            ? 'تم حذف عنصر المحتوى بنجاح.'
            : 'CMS item deleted successfully.');
    }

    private function resolveTable(string $table): string
    {
        $table = self::ALIASES[$table] ?? $table;

        abort_unless(isset(CmsManagement::TABLES[$table]), 404);

        return $table;
    }

    private function resolveId(Request $request, ?string $id): string
    {
        if ($id !== null && $id !== '') {
            return $id;
        }

        // Accept alternate identifier keys so named routes with different param names still resolve.
        foreach (['id', 'cms', 'item', 'record', 'lookup'] as $key) {
            $value = $request->query($key);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedValues(Request $request, string $table, ?object $item = null): array
    {
        $isSocial = $table === 'cms_social_media_links';

        $rules = [
            'type' => ['required', 'string', 'max:255'],
            'content' => $isSocial
                ? ['required', 'string', 'max:255', 'url:http,https']
                : ['required', 'string', 'max:65000'],
        ];

        if (! $isSocial) {
            $rules['content_text'] = ['nullable', 'string', 'max:65000'];
        }

        $data = $request->validate($rules, $this->validationMessages($isSocial));
        $values = [
            'type' => $data['type'],
            'content' => $data['content'],
        ];

        if (! $isSocial) {
            $values['content_text'] = array_key_exists('content_text', $data)
                ? $data['content_text']
                : ($item?->content_text ?? null);
        }

        return $values;
    }

    private function savedMessage(string $table, bool $created): string
    {
        $isSocial = $table === 'cms_social_media_links';

        if ($this->isArabic()) {
            if ($isSocial) {
                return $created ? 'تم إنشاء رابط التواصل بنجاح.' : 'تم تحديث رابط التواصل بنجاح.';
            }

            return $created ? 'تم إنشاء المحتوى بنجاح.' : 'تم تحديث المحتوى بنجاح.';
        }

        if ($isSocial) {
            return $created ? 'Social link created successfully.' : 'Social link updated successfully.';
        }

        return $created ? 'Content created successfully.' : 'Content updated successfully.';
    }

    private function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(bool $isSocial): array
    {
        if ($this->isArabic()) {
            return [
                'type.required' => 'النوع مطلوب.',
                'type.string' => 'النوع غير صالح.',
                'type.max' => 'النوع طويل جداً.',
                'content.required' => $isSocial ? 'الرابط مطلوب.' : 'المحتوى مطلوب.',
                'content.string' => $isSocial ? 'الرابط غير صالح.' : 'المحتوى غير صالح.',
                'content.max' => $isSocial ? 'الرابط طويل جداً.' : 'المحتوى طويل جداً.',
                'content.url' => 'يجب أن يكون الرابط بصيغة http أو https صالحة.',
                'content_text.string' => 'النص البديل غير صالح.',
                'content_text.max' => 'النص البديل طويل جداً.',
            ];
        }

        return [
            'type.required' => 'The type is required.',
            'type.string' => 'The type is invalid.',
            'type.max' => 'The type is too long.',
            'content.required' => $isSocial ? 'The link is required.' : 'The content is required.',
            'content.string' => $isSocial ? 'The link is invalid.' : 'The content is invalid.',
            'content.max' => $isSocial ? 'The link is too long.' : 'The content is too long.',
            'content.url' => 'The link must be a valid http or https URL.',
            'content_text.string' => 'The plain-text content is invalid.',
            'content_text.max' => 'The plain-text content is too long.',
        ];
    }
}
