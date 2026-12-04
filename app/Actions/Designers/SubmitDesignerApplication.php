<?php

namespace App\Actions\Designers;

use App\Enums\BusinessRegistrationType;
use App\Enums\DesignerApplicationStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\DesignerApplication;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\DesignerApplicationReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitDesignerApplication
{
    /** @param array<string, mixed> $data */
    public function handle(User $user, array $data): DesignerApplication
    {
        $application = DB::transaction(function () use ($user, $data): DesignerApplication {
            $application = $user->designerApplication;

            abort_if($application && ! $application->status->canBeEdited(), 422, 'This application cannot be edited now.');

            $application ??= new DesignerApplication(['user_id' => $user->id]);
            $application->fill([...$data, ...$this->registration($data)]);

            if ($application->isDirty(['brand_name', 'registration_type', 'registration_number'])) {
                $application->registration_checked_at = null;
                $application->registration_checked_by = null;
            }

            $application->slug = $this->uniqueSlug($data['brand_name'], $application->id);
            $application->status = DesignerApplicationStatus::UnderReview;
            $application->submitted_at = now();
            $application->review_notes = null;
            $application->save();

            AuditLog::create([
                'actor_id' => $user->id,
                'event' => 'designer_application.submitted',
                'auditable_type' => $application->getMorphClass(),
                'auditable_id' => $application->id,
                'ip_address' => request()->ip(),
            ]);

            return $application;
        });

        User::query()
            ->whereIn('role', [UserRole::Staff, UserRole::Administrator])
            ->each(fn (User $reviewer) => $reviewer->notify(new CustomRequestUpdated('Designer application to review', "{$application->brand_name} submitted a designer application.", route('admin.designer-applications.show', $application))));

        $user->notify(new DesignerApplicationReceived($application->brand_name));

        return $application;
    }

    /**
     * Keep the registration number only with its type, in capitals and without spaces.
     *
     * @param  array<string, mixed>  $data
     * @return array{registration_type: string|null, registration_number: string|null}
     */
    private function registration(array $data): array
    {
        $type = BusinessRegistrationType::tryFrom((string) ($data['registration_type'] ?? ''));
        $number = Str::upper((string) preg_replace('/\s+/', '', (string) ($data['registration_number'] ?? '')));

        return [
            'registration_type' => $type?->value,
            'registration_number' => $type && $number !== '' ? $number : null,
        ];
    }

    private function uniqueSlug(string $brandName, ?int $exceptId): string
    {
        $base = Str::slug($brandName) ?: 'designer';
        $slug = $base;
        $suffix = 2;

        while (DesignerApplication::query()
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
