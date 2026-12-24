<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Support\ApiPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = Address::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(ApiPage::size($request));

        return ApiPage::response($addresses, AddressResource::collection($addresses->getCollection())->resolve($request), true);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, true);

        $address = new Address($data);
        // Ownership always comes from the authenticated token, never the payload.
        $address->user_id = $request->user()->id;
        $address->save();

        return response()->json((new AddressResource($address))->resolve($request), 201);
    }

    public function show(Request $request, int $address): JsonResponse
    {
        return response()->json((new AddressResource($this->owned($request, $address)))->resolve($request));
    }

    public function update(Request $request, int $address): JsonResponse
    {
        // Resolve ownership before validation so foreign addresses always 404.
        $record = $this->owned($request, $address);

        $record->fill($this->validated($request, false));
        $record->save();

        return response()->json((new AddressResource($record))->resolve($request));
    }

    public function destroy(Request $request, int $address): Response
    {
        $this->owned($request, $address)->delete();

        return response()->noContent();
    }

    private function owned(Request $request, int $id): Address
    {
        // Soft-deleted and other users' addresses are excluded from every lookup.
        return Address::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        $presence = $creating ? ['required'] : ['sometimes', 'required'];
        $locationPresence = $creating ? ['required'] : ['required_with:location'];

        return $request->validate([
            'name' => [...$presence, 'string', 'max:255'],
            'details' => [...$presence, 'string'],
            'mobile_no' => [...$presence, 'string', 'regex:/^\+?[0-9]{7,15}$/D'],
            'location' => [($creating ? 'required' : 'sometimes'), 'array'],
            'location.lat' => [...$locationPresence, 'numeric', 'between:-90,90'],
            'location.lng' => [...$locationPresence, 'numeric', 'between:-180,180'],
            // Reject ownership tampering instead of silently ignoring it.
            'user_id' => ['missing'],
        ]);
    }
}
