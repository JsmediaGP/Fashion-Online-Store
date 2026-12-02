<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\User;
use App\Services\CartService;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponPreviewController extends Controller
{
    public function __invoke(Request $request, CartService $cart, CouponService $coupons): JsonResponse
    {
        $data = $request->validate(['coupon_code' => ['required', 'string', 'max:40']]);
        /** @var User $user */
        $user = $request->user();
        $subtotal = $cart->itemsFor($user)->sum(fn (CartItem $item): int => $item->subtotalMinor());
        $quote = $coupons->quote($data['coupon_code'], $user, $subtotal);

        return response()->json([
            'code' => $quote['coupon']->code,
            'summary' => $quote['coupon']->summary(),
            'discount' => '−₦'.number_format($quote['discount'] / 100, 2),
            'fee_after_discount' => '₦'.number_format(($quote['fee'] - $quote['discount']) / 100, 2),
            'total' => '₦'.number_format(($subtotal + $quote['fee'] - $quote['discount']) / 100, 2),
        ]);
    }
}
