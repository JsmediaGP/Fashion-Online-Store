<?php

namespace App\Http\Controllers;

use App\Models\CustomRequestAttachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomRequestAttachmentController extends Controller
{
    public function __invoke(Request $request, CustomRequestAttachment $attachment): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $customRequest = $attachment->customRequest;
        abort_unless($customRequest->user_id === $user->id || $customRequest->designer_profile_id === $user->designerProfile?->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name, ['Content-Type' => $attachment->mime]);
    }
}
