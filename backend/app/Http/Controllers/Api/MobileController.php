<?php

namespace App\Http\Controllers\Api;

use App\Contracts\PaymentGateway;
use App\Contracts\PushSender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MobileCloseRequest;
use App\Http\Requests\Api\MobileDeviceRequest;
use App\Http\Requests\Api\MobileRemoveDeviceRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\VendorResource;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\AccountService;
use App\Services\MobileService;
use Illuminate\Http\Request;

class MobileController extends Controller
{
    public function __construct(private readonly AccountService $account, private readonly MobileService $service) {}

    public function config()
    {
        return response()->json(['currency' => config('sonic.local.currency'), 'minimum_version' => config('sonic.minimum_version'), 'maintenance' => app()->isDownForMaintenance(), 'locales' => ['ar', 'en'], 'payment_enabled' => app()->bound(PaymentGateway::class), 'push_enabled' => app()->bound(PushSender::class)]);
    }

    public function home(Request $request)
    {
        $active = Vendor::active();
        $ads = $this->service->home();

        return response()->json(['ads' => $ads, 'vendors' => VendorResource::collection($active->latest('id')->limit(10)->get())->resolve($request), 'products' => ProductResource::collection(Product::visible()->catalog()->latest('id')->limit(12)->get())->resolve($request)]);
    }

    public function page(string $slug)
    {
        $record = $this->service->page($slug);

        return response()->json(['slug' => $record->type, 'text' => $record->content_text ?? strip_tags($record->content)]);
    }

    public function sessions(Request $request)
    {
        return response()->json(['data' => $request->user()->tokens()->latest('id')->get(['id', 'name', 'last_used_at', 'created_at', 'expires_at'])]);
    }

    public function revoke(Request $request, int $session)
    {
        $request->user()->tokens()->findOrFail($session)->delete();

        return response()->noContent();
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->noContent();
    }

    public function device(MobileDeviceRequest $request)
    {
        $data = $request->validated();
        $this->service->device($request->user(), $data);

        return response()->noContent();
    }

    public function removeDevice(MobileRemoveDeviceRequest $request)
    {
        $data = $request->validated();
        $this->service->removeDevice($request->user(), $data);

        return response()->noContent();
    }

    public function close(MobileCloseRequest $request)
    {
        $data = $request->validated();
        $this->account->close($request->user()->id, $data);

        return response()->noContent();
    }
}
