<?php

namespace App\Services;

use App\Models\User;

/**
 * Record which version of the terms and the designer agreement a person accepted, and when.
 */
class LegalAcceptance
{
    public function __construct(private AuditLogger $audit) {}

    public function acceptTerms(User $user): void
    {
        $version = (string) config('marketplace.policy_version');

        $user->forceFill(['terms_version' => $version, 'terms_accepted_at' => now()])->save();
        $this->audit->record($user, 'legal.terms_accepted', $user, ['version' => $version]);
    }

    public function acceptDesignerAgreement(User $user): void
    {
        $version = (string) config('marketplace.designer_agreement_version');

        $user->forceFill(['designer_agreement_version' => $version, 'designer_agreement_accepted_at' => now()])->save();
        $this->audit->record($user, 'legal.designer_agreement_accepted', $user, ['version' => $version]);
    }
}
