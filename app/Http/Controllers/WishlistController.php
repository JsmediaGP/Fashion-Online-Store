<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $items = $user->wishlistItems()
            ->with(['product' => fn ($query) => $query
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->withSum('paidOrderItems as sold_count', 'quantity')
                ->with(['designerProfile.payoutAccount', 'category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])])
            ->latest('id')
            ->get();
        [$available, $unavailable] = $items->partition(fn (WishlistItem $item): bool => $item->product->isVisibleInShop());

        return view('account.wishlist', compact('available', 'unavailable'));
    }
}
