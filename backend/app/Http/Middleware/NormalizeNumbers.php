<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NormalizeNumbers
{
    private const FIELDS = ['mobile_no', 'price', 'quantity', 'initial_price', 'initial_stock', 'amount', 'max_uses_per_user', 'value', 'order_no', 'minimum_total', 'maximum_distance', 'min_price', 'max_price', 'lat', 'lng', 'latitude', 'longitude', 'per_page', 'page'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->has('signature')) {
            return $next($request);
        }

        $bag = $request->isJson() ? $request->json() : ($request->isMethod('GET') ? $request->query : $request->request);
        $input = $bag->all();
        array_walk_recursive($input, static function (&$value, $key): void {
            if (is_string($value) && in_array($key, self::FIELDS, true)) {
                $value = strtr($value, array_combine(
                    mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹٫'),
                    str_split('01234567890123456789.')
                ));
            }
        });
        $bag->replace($input);

        return $next($request);
    }
}
