<?php

namespace App\Services\Panel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CmsManagement
{
    public function __construct(private readonly PanelContext $panel) {}

    public const TABLES = [
        'cms_cms_terms' => 'terms',
        'cms_social_media_links' => 'social_links',
    ];

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        $sections = [];

        foreach (self::TABLES as $table => $key) {
            $sections[] = [
                'table' => $table,
                'key' => $key,
                'rows' => DB::table($table)->orderBy('id')->get(),
            ];
        }

        return [
            'sections' => $sections,
        ];
    }

    public function store(string $table, array $values): void
    {
        DB::table($table)->insert($values);
    }

    public function update(string $table, object $item, array $values): void
    {
        DB::table($table)->where('id', $item->id)->update($values);
    }

    public function destroy(string $table, object $item): void
    {
        DB::table($table)->where('id', $item->id)->delete();
    }

    public function findItem(string $table, string $id): object
    {
        $row = ctype_digit($id)
            ? DB::table($table)->where('id', (int) $id)->first()
            : null;

        abort_if($row === null, 404);

        return $row;
    }
}
