<?php

namespace App\Services\Panel;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PanelTable
{
    public static function choices(string $key): array
    {
        $ar = app()->getLocale() === 'ar';

        return match ($key) {
            'read' => $ar ? ['غير مقروء', 'مقروء'] : ['Unread', 'Read'],
            'enabled' => $ar ? ['غير نشط', 'نشط'] : ['Inactive', 'Active'],
            'kind' => array_combine(['products', 'coupons', 'offers', 'ads'], $ar ? ['منتجات', 'كوبونات', 'عروض', 'إعلانات'] : ['Products', 'Coupons', 'Offers', 'Ads']),
            'sms' => ['sent' => 'Sent', 'queued' => 'Queued', 'failed' => 'Failed', 'delivered' => 'Delivered'],
            default => DB::table($key)->orderBy('id')->get()->mapWithKeys(function ($row) use ($ar) {
                $label = $row->name;
                if ($ar && property_exists($row, 'code')) {
                    $label = match ($row->code) {
                        'active' => 'نشط',
                        'inactive' => 'غير نشط',
                        'pending' => 'قيد المراجعة',
                        'approved' => 'معتمد',
                        'rejected' => 'مرفوض',
                        default => $row->name,
                    };
                }

                return [$row->id => $label];
            })->all(),
        };
    }

    public static function apply($query, array $fields, array $filters = [], string $date = 'created_at', ?callable $more = null)
    {
        $rules = ['q' => 'nullable|string|max:150', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'per_page' => 'nullable|in:10,25,50,100', 'page' => 'nullable|integer|min:1|max:1000000'];
        foreach ($filters as $name => $column) {
            $rules[$name] = $name === 'kind' || $name === 'sms' ? 'nullable|string|max:30' : 'nullable|integer|min:0';
        }
        $data = request()->validate($rules, [
            'to.after_or_equal' => app()->getLocale() === 'ar'
                ? 'تاريخ النهاية يجب أن يكون مساوياً لتاريخ البداية أو بعده.'
                : 'The end date must be on or after the start date.',
        ]);
        $q = trim($data['q'] ?? '');
        $asciiQ = strtr($q, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        if ($q !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $asciiLike = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $asciiQ).'%';
            $hasAltDigits = $asciiLike !== $like;
            $query->where(function ($group) use ($like, $asciiLike, $hasAltDigits, $fields, $more) {
                foreach ($fields as $column) {
                    $group->orWhereRaw("$column LIKE ? ESCAPE '!'", [$like]);
                    if ($hasAltDigits) {
                        $group->orWhereRaw("$column LIKE ? ESCAPE '!'", [$asciiLike]);
                    }
                }
                if ($more) {
                    $more($group, $hasAltDigits ? $asciiLike : $like);
                }
            });
        }
        foreach ($filters as $name => $column) {
            if (isset($data[$name])) {
                $query->where($column, $data[$name]);
            }
        }
        if (isset($data['from'])) {
            $query->where($date, '>=', $data['from'].' 00:00:00');
        }
        if (isset($data['to'])) {
            $query->where($date, '<', Carbon::parse($data['to'])->addDay()->startOfDay());
        }

        return $query;
    }

    public static function page($query, array $fields, array $filters = [], string $date = 'created_at', ?callable $more = null)
    {
        return self::apply($query, $fields, $filters, $date, $more)->paginate(request()->integer('per_page') ?: 25)->withQueryString();
    }

    public static function backUrl(string $resource): string
    {
        $index = 'dash.'.$resource.'.index';
        $userId = auth('web')->id();
        $filters = $userId ? session('panel.filters.'.$userId.'.'.$resource, []) : [];

        return route($index, is_array($filters) ? $filters : []);
    }
}
