<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ApiPage
{
    public static function size(Request $request): int
    {
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'between:1,100'], 'page' => ['sometimes', 'integer', 'between:1,1000000']]);

        return (int) ($data['per_page'] ?? 20);
    }

    public static function response(LengthAwarePaginator $page, iterable $data, bool $flat = false): JsonResponse
    {
        $meta = ['current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()];

        return response()->json($flat ? $data : ['data' => $data] + $meta)->header('X-Total', (string) $page->total())->header('X-Last-Page', (string) $page->lastPage());
    }
}
