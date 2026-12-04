<?php

namespace App\Actions\Designers;

use App\Enums\DesignerApplicationStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\DesignerApplication;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\DesignerApplicationDecided;
use App\Notifications\DesignerRegistrationChecked;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewDesignerApplication
{
    public function approve(DesignerApplication $application, User $reviewer): DesignerProfile
    {
        $this->ensureReviewable($application, $reviewer);

        $profile = DB::transaction(function () use ($application, $reviewer): DesignerProfile {
            $application->update([
                'status' => DesignerApplicationStatus::Approved,
                'review_notes' => null,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->id,
            ]);

            $profile = DesignerProfile::updateOrCreate(
                ['user_id' => $application->user_id],
                [
                    'designer_application_id' => $application->id,
                    'status' => DesignerProfileStatus::Active,
                    'brand_name' => $application->brand_name,
                    'slug' => $application->slug,
                    'bio' => $application->bio,
                    'city' => $application->city,
                    'state' => $application->state,
                    'categories' => $application->categories,
                    'business_email' => $application->user->email,
                    'business_phone' => $application->business_phone,
                    'website_url' => $application->portfolio_url,
                    'instagram_handle' => $application->instagram_handle,
                    'offers_ready_to_wear' => in_array('Ready-to-wear', $application->categories, true),
                    'offers_custom_orders' => in_array('Custom orders', $application->categories, true),
                    'approved_at' => now(),
                ],
            );

            $application->user()->update(['role' => UserRole::Designer]);
            $this->audit($reviewer, $application, 'approved');

            return $profile;
        });

        $application->user?->notify(new DesignerApplicationDecided(DesignerApplicationStatus::Approved, $application->brand_name));

        return $profile;
    }

    public function requestRevision(DesignerApplication $application, User $reviewer, string $notes): void
    {
        $this->ensureReviewable($application, $reviewer);
        $this->requireNotes($notes);
        $this->decide($application, $reviewer, DesignerApplicationStatus::RevisionRequested, $notes);
    }

    public function reject(DesignerApplication $application, User $reviewer, string $notes): void
    {
        $this->ensureReviewable($application, $reviewer);
        $this->requireNotes($notes);
        $this->decide($application, $reviewer, DesignerApplicationStatus::Rejected, $notes);
    }

    private function decide(DesignerApplication $application, User $reviewer, DesignerApplicationStatus $status, string $notes): void
    {
        DB::transaction(function () use ($application, $reviewer, $status, $notes): void {
            $application->update([
                'status' => $status,
                'review_notes' => trim($notes),
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->id,
            ]);

            $this->audit($reviewer, $application, $status->value, ['notes' => trim($notes)]);
        });

        $application->user?->notify(new DesignerApplicationDecided($status, $application->brand_name, trim($notes)));
    }

    /**
     * Record that a reviewer looked the business registration number up and it belongs to this brand.
     */
    public function confirmRegistration(DesignerApplication $application, User $reviewer): void
    {
        abort_unless($reviewer->canReviewDesignerApplications(), 403);

        if ($application->registration_type === null) {
            throw ValidationException::withMessages(['registration' => 'This application has no business registration number to check.']);
        }

        DB::transaction(function () use ($application, $reviewer): void {
            $application->forceFill(['registration_checked_at' => now(), 'registration_checked_by' => $reviewer->id])->save();
            $this->audit($reviewer, $application, 'registration_checked', [
                'registration_type' => $application->registration_type->value,
                'registration_number' => $application->registration_number,
            ]);
        });

        $application->user?->notify(new DesignerRegistrationChecked(
            $application->brand_name,
            $application->registration_type->numberLabel(),
            (string) $application->registration_number,
        ));
    }

    private function ensureReviewable(DesignerApplication $application, User $reviewer): void
    {
        abort_unless($reviewer->canReviewDesignerApplications(), 403);

        if ($application->status !== DesignerApplicationStatus::UnderReview) {
            throw ValidationException::withMessages(['application' => 'Only applications under review can be decided.']);
        }
    }

    private function requireNotes(string $notes): void
    {
        if (trim($notes) === '') {
            throw ValidationException::withMessages(['notes' => 'Please explain the decision to the applicant.']);
        }
    }

    /** @param array<string, mixed> $metadata */
    private function audit(User $reviewer, DesignerApplication $application, string $decision, array $metadata = []): void
    {
        AuditLog::create([
            'actor_id' => $reviewer->id,
            'event' => "designer_application.{$decision}",
            'auditable_type' => $application->getMorphClass(),
            'auditable_id' => $application->id,
            'metadata' => $metadata,
            'ip_address' => request()->ip(),
        ]);
    }
}
