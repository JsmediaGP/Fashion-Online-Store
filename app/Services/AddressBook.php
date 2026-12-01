<?php

namespace App\Services;

use App\Models\DeliveryAddress;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddressBook
{
    public const MAXIMUM_ADDRESSES = 10;

    /** @param array<string, mixed> $data */
    public function add(User $user, array $data): DeliveryAddress
    {
        return DB::transaction(function () use ($user, $data): DeliveryAddress {
            User::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->deliveryAddresses()->count() >= self::MAXIMUM_ADDRESSES) {
                throw ValidationException::withMessages(['label' => 'You can save up to '.self::MAXIMUM_ADDRESSES.' addresses. Remove one first.']);
            }

            $address = $user->deliveryAddresses()->create([...$data, 'is_default' => false]);

            if (($data['is_default'] ?? false) || $user->deliveryAddresses()->count() === 1) {
                $this->makeDefault($address);
            }

            return $address;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(DeliveryAddress $address, array $data): void
    {
        DB::transaction(function () use ($address, $data): void {
            $address->update(Arr::except($data, 'is_default'));

            if ($data['is_default'] ?? false) {
                $this->makeDefault($address);
            }
        });
    }

    public function remove(DeliveryAddress $address): void
    {
        DB::transaction(function () use ($address): void {
            $address->delete();

            if ($address->is_default && $next = $address->user->deliveryAddresses()->latest('id')->first()) {
                $this->makeDefault($next);
            }
        });
    }

    /**
     * Save the address used for an order, unless it is already saved or the book is full.
     *
     * @param  array<string, mixed>  $data
     */
    public function remember(User $user, array $data): void
    {
        $address = Arr::only($data, ['contact_name', 'contact_phone', 'address_line_one', 'address_line_two', 'city', 'state', 'delivery_instructions']);

        if (blank($address['address_line_one'] ?? null) || blank($address['city'] ?? null) || blank($address['state'] ?? null)) {
            return;
        }

        $isSaved = $user->deliveryAddresses()
            ->where('address_line_one', $address['address_line_one'])
            ->where('city', $address['city'])
            ->where('state', $address['state'])
            ->exists();

        if ($isSaved || $user->deliveryAddresses()->count() >= self::MAXIMUM_ADDRESSES) {
            return;
        }

        $this->add($user, [
            ...$address,
            'contact_phone' => str($address['contact_phone'])->limit(30, '')->toString(),
            'contact_name' => str($address['contact_name'])->limit(120, '')->toString(),
            'delivery_instructions' => isset($address['delivery_instructions']) ? str($address['delivery_instructions'])->limit(500, '')->toString() : null,
            'label' => str($address['address_line_one'])->limit(57)->toString(),
        ]);
    }

    private function makeDefault(DeliveryAddress $address): void
    {
        $address->user->deliveryAddresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        $address->update(['is_default' => true]);
    }
}
