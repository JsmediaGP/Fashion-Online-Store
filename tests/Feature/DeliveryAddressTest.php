<?php

namespace Tests\Feature;

use App\Models\DeliveryAddress;
use App\Models\User;
use App\Services\AddressBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_first_address_becomes_the_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->data())->assertRedirect(route('account.addresses.index'));

        $this->assertTrue($user->deliveryAddresses()->sole()->is_default);
        $this->get(route('account.addresses.index'))->assertOk()->assertSee('12 Allen Avenue');
    }

    public function test_only_one_address_is_the_default(): void
    {
        $user = User::factory()->create();
        $first = DeliveryAddress::factory()->for($user)->create(['is_default' => true]);

        $this->actingAs($user)->post(route('account.addresses.store'), $this->data(['is_default' => '1']));

        $this->assertFalse($first->refresh()->is_default);
        $this->assertSame(1, $user->deliveryAddresses()->where('is_default', true)->count());
    }

    public function test_removing_the_default_chooses_another(): void
    {
        $user = User::factory()->create();
        $default = DeliveryAddress::factory()->for($user)->create(['is_default' => true]);
        $other = DeliveryAddress::factory()->for($user)->create();

        $this->actingAs($user)->delete(route('account.addresses.destroy', $default));

        $this->assertModelMissing($default);
        $this->assertTrue($other->refresh()->is_default);
    }

    public function test_an_address_can_be_updated(): void
    {
        $address = DeliveryAddress::factory()->create();

        $this->actingAs($address->user)->put(route('account.addresses.update', $address), $this->data(['city' => 'Surulere']))->assertSessionHasNoErrors();

        $this->assertSame('Surulere', $address->refresh()->city);
    }

    public function test_other_customers_cannot_change_an_address(): void
    {
        $address = DeliveryAddress::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->put(route('account.addresses.update', $address), $this->data())->assertNotFound();
        $this->delete(route('account.addresses.destroy', $address))->assertNotFound();
        $this->get(route('account.addresses.index'))->assertDontSee($address->address_line_one);
        $this->assertModelExists($address);
    }

    public function test_invalid_addresses_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('account.addresses.store'), $this->data(['state' => 'Atlantis', 'contact_phone' => 'call me', 'city' => '']))
            ->assertSessionHasErrors(['state', 'contact_phone', 'city']);

        $this->assertDatabaseEmpty('delivery_addresses');
    }

    public function test_the_address_book_has_a_limit(): void
    {
        $user = User::factory()->create();
        DeliveryAddress::factory()->count(AddressBook::MAXIMUM_ADDRESSES)->for($user)->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->data())->assertSessionHasErrors('label');
    }

    public function test_a_used_address_is_remembered_once(): void
    {
        $user = User::factory()->create();
        $book = app(AddressBook::class);

        $book->remember($user, $this->data());
        $book->remember($user, $this->data());
        $book->remember($user, $this->data(['address_line_one' => null]));

        $this->assertSame('12 Allen Avenue', $user->deliveryAddresses()->sole()->address_line_one);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return [
            'label' => 'Home',
            'contact_name' => 'Amaka Obi',
            'contact_phone' => '+2348012345678',
            'address_line_one' => '12 Allen Avenue',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            ...$overrides,
        ];
    }
}
