<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RejectDisabledAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Resolve current status even if the guard has cached an older User instance.
        $status = DB::table('um_users as u')
            ->join('um_users_status as s', 's.id', '=', 'u.status_id')
            ->where('u.id', $user->getAuthIdentifier())
            ->whereNull('u.deleted_at')
            ->whereNotNull('u.mobile_verified_at')
            ->value('s.code');

        if ($status !== 'active') {
            return response()->json(['message' => 'Account is suspended or inactive.'], 403);
        }

        return $next($request);
    }
}
