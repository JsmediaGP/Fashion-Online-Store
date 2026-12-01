<?php

namespace App\Http\Controllers;

use App\Enums\NigeriaState;
use App\Http\Requests\SaveDeliveryAddressRequest;
use App\Models\DeliveryAddress;
use App\Models\User;
use App\Services\AddressBook;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryAddressController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('account.addresses.index', [
            'addresses' => $user->deliveryAddresses()->ordered()->get(),
            'states' => NigeriaState::cases(),
            'user' => $user,
        ]);
    }

    public function store(SaveDeliveryAddressRequest $request, AddressBook $addresses): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $addresses->add($user, $request->validated());

        return to_route('account.addresses.index')->with('status', 'Address saved.');
    }

    public function update(SaveDeliveryAddressRequest $request, DeliveryAddress $deliveryAddress, AddressBook $addresses): RedirectResponse
    {
        abort_unless($deliveryAddress->user_id === $request->user()?->id, 404);
        $addresses->update($deliveryAddress, $request->validated());

        return to_route('account.addresses.index')->with('status', 'Address updated.');
    }

    public function destroy(Request $request, DeliveryAddress $deliveryAddress, AddressBook $addresses): RedirectResponse
    {
        abort_unless($deliveryAddress->user_id === $request->user()?->id, 404);
        $addresses->remove($deliveryAddress);

        return to_route('account.addresses.index')->with('status', 'Address removed.');
    }
}
