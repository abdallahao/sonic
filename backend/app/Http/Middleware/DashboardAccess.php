<?php

namespace App\Http\Middleware;

use App\Models\Vendor;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DashboardAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // Keep locale/RTL consistent for every protected panel route.
        $locale = $request->session()->get('locale', 'ar');
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';

        app()->setLocale($locale);
        view()->share([
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
        ]);

        $user = $request->user('web');

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        // Active status must exist and map to the seeded "active" code.
        $active = $user->status_id !== null
            && DB::table('um_users_status')->where('id', $user->status_id)->value('code') === 'active';

        if ($active && $user->hasRole('VendorStaff', 'web')) {
            abort_unless($user->staff_vendor_id && Vendor::active()->whereKey($user->staff_vendor_id)->exists(), 403);
            if ($request->routeIs('dashboard')) {
                return redirect()->route('dash.drafts.index');
            }
            abort_unless($request->routeIs('dash.drafts.index', 'dash.drafts.store', 'dash.drafts.template'), 403);

            return $next($request);
        }
        $allowedRole = $user->roles()
            ->where('guard_name', 'web')
            ->whereIn('name', ['Admin', 'Vendor'])
            ->exists();

        if (! $active || ! $allowedRole) {
            abort(403);
        }

        $response = $next($request);
        // Preserve only validated list filters on same-resource redirects, never an arbitrary return URL.
        $name = (string) $request->route()->getName();
        if (preg_match('/^dash\.(orders|products|users|sms|contacts|approvals|vendors|branches|drivers|categories|coupons|offers|ads)\.(\w+)$/D', $name, $parts)) {
            $index = 'dash.'.$parts[1].'.index';
            $key = 'panel.filters.'.$user->id.'.'.$parts[1];
            if ($name === $index && $request->isMethod('get') && $response->isSuccessful()) {
                $request->session()->put($key, $request->only(['q', 'from', 'to', 'status', 'type', 'review', 'kind', 'sms', 'read', 'page', 'per_page', 'trashed']));
            } elseif (! $request->isMethod('get') && $response instanceof RedirectResponse && $response->getTargetUrl() === route($index)) {
                $response->setTargetUrl(route($index, $request->session()->get($key, [])));
            }
        }

        return $response;
    }
}
