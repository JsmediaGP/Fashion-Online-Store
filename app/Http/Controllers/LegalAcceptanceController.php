<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\LegalAcceptance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegalAcceptanceController extends Controller
{
    public function show(Request $request, AuthenticationRedirector $redirector): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->needsLegalAcceptance()) {
            return redirect()->intended($redirector->destination($user));
        }

        return view('legal.accept', [
            'needsTerms' => ! $user->hasAcceptedCurrentTerms(),
            'needsDesignerAgreement' => $this->needsDesignerAgreement($user),
            'isUpdate' => $user->terms_version !== null,
        ]);
    }

    public function store(Request $request, LegalAcceptance $acceptance, AuthenticationRedirector $redirector): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $needsTerms = ! $user->hasAcceptedCurrentTerms();
        $needsDesignerAgreement = $this->needsDesignerAgreement($user);

        $request->validate([
            'terms' => [$needsTerms ? 'accepted' : 'nullable'],
            'designer_agreement' => [$needsDesignerAgreement ? 'accepted' : 'nullable'],
        ], [
            'terms.accepted' => 'Tick the box to agree to the terms, returns policy and privacy policy.',
            'designer_agreement.accepted' => 'Tick the box to agree to the designer agreement.',
        ]);

        if ($needsTerms) {
            $acceptance->acceptTerms($user);
        }

        if ($needsDesignerAgreement) {
            $acceptance->acceptDesignerAgreement($user);
        }

        return redirect()->intended($redirector->destination($user))->with('status', 'Thank you. You can carry on.');
    }

    private function needsDesignerAgreement(User $user): bool
    {
        return $user->role === UserRole::Designer && ! $user->hasAcceptedCurrentDesignerAgreement();
    }
}
