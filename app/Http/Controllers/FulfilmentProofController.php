<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\OrderFulfilment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FulfilmentProofController extends Controller
{
    public function __invoke(Request $request, int $fulfilment): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = OrderFulfilment::query()
            ->with(['designerOrder.order', 'designerOrder.designerProfile'])
            ->findOrFail($fulfilment);
        $canAccess = match ($user->role) {
            UserRole::Customer => $record->designerOrder->order->user_id === $user->id,
            UserRole::Designer => $record->designerOrder->designerProfile?->user_id === $user->id,
            UserRole::Staff, UserRole::Administrator => true,
        };

        [$path, $name] = $request->query('kind') === 'delivery'
            ? [$record->delivery_proof_path, $record->delivery_proof_original_name ?: 'delivery-proof']
            : [$record->proof_path, $record->proof_original_name ?: 'dispatch-proof'];

        abort_unless($canAccess && filled($path), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists((string) $path), 404);

        return $disk->download((string) $path, $name);
    }
}
