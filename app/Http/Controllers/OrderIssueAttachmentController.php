<?php

namespace App\Http\Controllers;

use App\Models\OrderIssueAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderIssueAttachmentController extends Controller
{
    public function __invoke(OrderIssueAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->issue);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name, ['Content-Type' => $attachment->mime]);
    }
}
