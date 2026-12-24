<?php

namespace App\Services\Panel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SettingManagement
{
    public function __construct(private readonly PanelContext $panel) {}

    public const SEEDED_CURRENCY_CODES = ['ILS'];

    public const TYPES = [
        'countries' => 'core_countries',
        'provinces' => 'core_country_provinces',
        'currencies' => 'core_currencies',
    ];

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        $countries = DB::table('core_countries')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $provinces = DB::table('core_country_provinces as p')
            ->leftJoin('core_countries as c', 'c.id', '=', 'p.country_id')
            ->whereNull('p.deleted_at')
            ->orderBy('p.name')
            ->select('p.*', 'c.name as country_name')
            ->get();

        $currencies = DB::table('core_currencies')
            ->whereNull('deleted_at')
            ->orderBy('code')
            ->get();

        return [
            'countries' => $countries,
            'provinces' => $provinces,
            'currencies' => $currencies,
            'seededCurrencyCodes' => self::SEEDED_CURRENCY_CODES,
        ];
    }

    public function store(string $type, array $values): void
    {
        DB::table(self::TYPES[$type])->insert($values);
    }

    public function update(string $type, object $row, array $data): void
    {
        DB::table(self::TYPES[$type])->where('id', $row->id)->update($data);
    }

    public function destroy(string $type, object $row): void
    {
        DB::table(self::TYPES[$type])
            ->where('id', $row->id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);
    }

    public function findRow(string $type, string $id): object
    {
        $row = ctype_digit($id)
            ? DB::table(self::TYPES[$type])->where('id', (int) $id)->whereNull('deleted_at')->first()
            : null;

        abort_if($row === null, 404);

        return $row;
    }

    public function countryOptions()
    {
        return DB::table('core_countries')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();
    }

    public function isReferenced(string $type, object $row): bool
    {
        return match ($type) {
            'countries' => DB::table('core_country_provinces')
                ->where('country_id', $row->id)
                ->whereNull('deleted_at')
                ->exists(),
            'provinces' => DB::table('um_users')
                ->where('province_id', $row->id)
                ->exists(),
            'currencies' => in_array($row->code, self::SEEDED_CURRENCY_CODES, true)
                || DB::table('pm_products')->where('currency_id', $row->id)->exists()
                || DB::table('pm_payments')->where('currency_id', $row->id)->exists(),
        };
    }
}
