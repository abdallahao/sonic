<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ContactStoreRequest;
use App\Services\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ContactController extends Controller
{
    public function __construct(private readonly ContactService $service) {}

    public function store(ContactStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $now = now();
        $row = [
            'email' => $data['email'] ?? null,
            'mobile_no' => $data['mobile_no'] ?? null,
            'content' => $data['content'],
            'is_read' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // Link to the caller when auth and the optional created_by column are both present.
        $user = Auth::guard('sanctum')->user();
        if ($user !== null && Schema::hasColumn('cms_contact_us', 'created_by')) {
            $row['created_by'] = $user->id;
        }

        $id = $this->service->submit($row);

        return response()->json([
            'id' => (int) $id,
            'email' => $row['email'],
            'mobile_no' => $row['mobile_no'],
            'content' => $row['content'],
            'is_read' => false,
        ], 201);
    }
}
