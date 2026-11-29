<?php

namespace App\Http\Controllers;

use App\Models\CustomProductionUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomProductionImageController extends Controller
{
    public function __invoke(Request $request, CustomProductionUpdate $productionUpdate): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $customRequest = $productionUpdate->customRequest;
        abort_unless($customRequest->user_id === $user->id || $customRequest->designer_profile_id === $user->designerProfile?->id, 404);
        abort_if($productionUpdate->image_path === null || ! Storage::disk('local')->exists($productionUpdate->image_path), 404);

        return Storage::disk('local')->download($productionUpdate->image_path, $productionUpdate->image_original_name ?? 'progress-image', ['Content-Type' => $productionUpdate->image_mime ?? 'application/octet-stream']);
    }
}
