<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\User;
use App\Services\Panel\DriverManagement;
use App\Services\Panel\PanelTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function __construct(private readonly DriverManagement $management) {}

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.drivers.index', [
            'drivers' => PanelTable::page(Driver::query()
                ->with('user')
                ->orderBy('id'), ['driving_license_no'], ['status' => 'status_id', 'type' => 'type_id'], 'created_at', fn ($q, $like) => $q->orWhereHas('user', fn ($u) => $u->whereRaw("full_name LIKE ? ESCAPE '!' OR mobile_no LIKE ? ESCAPE '!'", [$like, $like]))),
            'types' => $this->management->types(),
            'statuses' => $this->management->statuses(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        $types = $this->management->types();
        $statuses = $this->management->statuses();

        return view('admin.drivers.form', [
            'driver' => new Driver,
            'types' => $types,
            'statuses' => $statuses,
            'driverAccounts' => $this->driverAccounts(),
            'currentTypeId' => $types->firstWhere('code', 'car')?->id ?? $types->first()?->id,
            'currentStatusId' => $statuses->firstWhere('code', 'active')?->id ?? $statuses->first()?->id,
            'currentUserId' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->management->validateDriver($request, null);

        $this->management->store($data);

        return redirect()->route('dash.drivers.index')->with('status', $this->management->isArabic()
            ? 'تم إنشاء السائق بنجاح.'
            : 'Driver created successfully.');
    }

    public function edit(Request $request, Driver $driver): View
    {
        $this->authorizeAdmin($request);

        return view('admin.drivers.form', [
            'driver' => $driver,
            'types' => $this->management->types(),
            'statuses' => $this->management->statuses(),
            'driverAccounts' => $this->driverAccounts($driver->id),
            'currentTypeId' => $driver->type_id,
            'currentStatusId' => $driver->status_id,
            'currentUserId' => $driver->user_id,
        ]);
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->management->validateDriver($request, $driver);

        $this->management->update($driver, $data);

        return redirect()->route('dash.drivers.index')->with('status', $this->management->isArabic()
            ? 'تم تحديث السائق بنجاح.'
            : 'Driver updated successfully.');
    }

    public function destroy(Request $request, Driver $driver): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $this->management->destroy($driver);

        return redirect()->route('dash.drivers.index')->with('status', $this->management->isArabic()
            ? 'تم حذف السائق بنجاح.'
            : 'Driver deleted successfully.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }

    /**
     * @return Collection<int, User>
     */
    private function driverAccounts(?int $ignoreDriverId = null): Collection
    {
        // user_id is unique on dr_drivers, so hide accounts already linked elsewhere.
        $linkedUserIds = Driver::query()
            ->when($ignoreDriverId !== null, fn ($query) => $query->where('id', '!=', $ignoreDriverId))
            ->pluck('user_id');

        return User::query()
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'Driver')
                ->where('guard_name', 'web'))
            ->whereNotIn('id', $linkedUserIds)
            ->orderBy('full_name')
            ->get();
    }
}
