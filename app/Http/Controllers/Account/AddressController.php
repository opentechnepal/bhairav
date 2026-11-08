<?php

namespace App\Http\Controllers\Account;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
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

        $provinces = json_decode(file_get_contents(resource_path('data/nepal-locations.json')), true);
        $seo = SeoHelper::forNoIndex('Addresses', route('account.addresses.index'));

        if ($request->query('mode') === 'form') {
            $address = $request->query('edit')
                ? $request->user()->addresses()->findOrFail($request->integer('edit'))
                : null;

            return view('account.addresses.partials.form', compact('provinces', 'address'));
        }

        if ($request->header('HX-Request') && ! $request->query('mode')) {
            return view('account.addresses.partials.list', compact('addresses'));
        }

        return view('account.addresses.index', compact('addresses', 'provinces', 'seo'));
    }

    public function store(StoreAddressRequest $request)
    {
        $validated = $request->validated();

        if ($validated['is_default'] ?? false) {
            $this->clearDefault($request);
        }

        $request->user()->addresses()->create($validated);

        return $this->listResponse($request, 'Address saved.');
    }

    public function update(StoreAddressRequest $request, Address $address)
    {
        $this->ensureOwner($request, $address);

        $validated = $request->validated();

        if ($validated['is_default'] ?? false) {
            $this->clearDefault($request, exceptId: $address->id);
        }

        $address->update($validated);

        return $this->listResponse($request, 'Address updated.');
    }

    public function destroy(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);
        $address->delete();

        return $this->listResponse($request, 'Address deleted.');
    }

    public function setDefault(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);

        $this->clearDefault($request, exceptId: $address->id);
        $address->update(['is_default' => true]);

        return $this->listResponse($request, 'Default address updated.');
    }

    protected function listResponse(Request $request, string $message)
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($request->header('HX-Request')) {
            return view('account.addresses.partials.list', compact('addresses'))
                ->with('success', $message);
        }

        return redirect()->route('account.addresses.index')->with('success', $message);
    }

    protected function ensureOwner(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }

    protected function clearDefault(Request $request, ?int $exceptId = null): void
    {
        $request->user()->addresses()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->update(['is_default' => false]);
    }
}
