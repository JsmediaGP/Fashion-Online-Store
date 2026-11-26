<?php

namespace App\Livewire\Forms;

use App\Services\CartService;
use Livewire\Form;

class AddToCartForm extends Form
{
    public int|string|null $variantId = null;

    public int|string $quantity = 1;

    /** @return array{variantId: int, quantity: int} */
    public function validatedSelection(): array
    {
        $data = $this->validate([
            'variantId' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAXIMUM_QUANTITY_PER_ITEM],
        ], [
            'variantId.required' => 'Choose a size and colour option.',
        ]);

        return [
            'variantId' => (int) $data['variantId'],
            'quantity' => (int) $data['quantity'],
        ];
    }
}
