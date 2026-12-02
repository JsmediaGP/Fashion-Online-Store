<?php

namespace App\Http\Controllers;

use App\Enums\SupportTopic;
use App\Enums\UserRole;
use App\Http\Requests\StoreSupportMessageRequest;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\SupportMessageReceived;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class ContactController extends Controller
{
    public function create(Request $request): View
    {
        return view('contact', ['topics' => SupportTopic::cases(), 'user' => $request->user()]);
    }

    public function store(StoreSupportMessageRequest $request): RedirectResponse
    {
        $data = Arr::except($request->validated(), 'website');
        $message = SupportMessage::query()->create([
            ...$data,
            'email' => Str::lower($data['email']),
            'user_id' => $request->user()?->id,
            'reference' => 'ASX-HELP-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
        ]);

        Notification::send(User::query()->whereIn('role', [UserRole::Staff, UserRole::Administrator])->get(), new SupportMessageReceived($message));

        if (filled($address = config('marketplace.support_email'))) {
            Notification::route('mail', $address)->notify(new SupportMessageReceived($message));
        }

        return to_route('contact.create')->with('status', "Thank you. Your message {$message->reference} was sent. We will reply by email.");
    }
}
