<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Responses\ApiResponse;
use App\Models\Address;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return ApiResponse::success(AddressResource::collection($addresses));
    }

    public function store(Request $request)
    {
        $validated = $this->validateAddress($request);

        if ($validated['is_default'] ?? false) {
            $this->clearDefault($request);
        }

        $address = $request->user()->addresses()->create($validated);

        return ApiResponse::success(new AddressResource($address), [], 201);
    }

    public function update(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);

        $validated = $this->validateAddress($request, partial: true);

        if ($validated['is_default'] ?? false) {
            $this->clearDefault($request, exceptId: $address->id);
        }

        $address->update($validated);

        return ApiResponse::success(new AddressResource($address->fresh()));
    }

    public function setDefault(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);

        $this->clearDefault($request, exceptId: $address->id);
        $address->update(['is_default' => true]);

        return ApiResponse::success(new AddressResource($address->fresh()));
    }

    public function destroy(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);

        $address->delete();

        return ApiResponse::success(['message' => 'Address deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAddress(Request $request, bool $partial = false): array
    {
        $rules = [
            'label' => 'nullable|string|max:100',
            'name' => ($partial ? 'sometimes|' : '').'required|string|max:255',
            'phone' => ($partial ? 'sometimes|' : '').'required|regex:/^98[0-9]{8}$/',
            'province' => ($partial ? 'sometimes|' : '').'required|string|max:255',
            'district' => ($partial ? 'sometimes|' : '').'required|string|max:255',
            'municipality' => 'nullable|string|max:255',
            'ward' => 'nullable|string|max:50',
            'street' => ($partial ? 'sometimes|' : '').'required|string|max:500',
            'is_default' => 'sometimes|boolean',
        ];

        return $request->validate($rules);
    }

    protected function ensureOwner(Request $request, Address $address): void
    {
        if ($address->user_id !== $request->user()->id) {
            abort(403, 'This address does not belong to you.');
        }
    }

    protected function clearDefault(Request $request, ?int $exceptId = null): void
    {
        $request->user()->addresses()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->update(['is_default' => false]);
    }
}
