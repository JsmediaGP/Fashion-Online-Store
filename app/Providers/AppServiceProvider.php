<?php

namespace App\Providers;

use App\Contracts\BankDirectory;
use App\Contracts\PaymentGateway;
use App\Contracts\RefundGateway;
use App\Contracts\TransferGateway;
use App\Enums\UserRole;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserCanReviewDesignerApplications;
use App\Http\Middleware\EnsureUserIsDesigner;
use App\Models\User;
use App\Payments\PaystackBankDirectory;
use App\Payments\PaystackGateway;
use App\Payments\PaystackRefundGateway;
use App\Payments\PaystackTransferGateway;
use App\Payments\SimulatedBankDirectory;
use App\Payments\SimulatedRefundGateway;
use App\Payments\SimulatedTransferGateway;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, PaystackGateway::class);
        $this->app->bind(TransferGateway::class, fn () => config('marketplace.transfer_driver') === 'paystack'
            ? app(PaystackTransferGateway::class)
            : app(SimulatedTransferGateway::class));
        $this->app->bind(BankDirectory::class, fn () => config('marketplace.bank_lookup') === 'paystack'
            ? app(PaystackBankDirectory::class)
            : app(SimulatedBankDirectory::class));
        $this->app->bind(RefundGateway::class, fn () => config('marketplace.transfer_driver') === 'paystack'
            ? app(PaystackRefundGateway::class)
            : app(SimulatedRefundGateway::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('review-designer-applications', fn (User $user): bool => $user->canReviewDesignerApplications());
        Gate::define('moderate-products', fn (User $user): bool => $user->canReviewDesignerApplications());
        Gate::define('resolve-delivery-disputes', fn (User $user): bool => $user->canReviewDesignerApplications());

        foreach (['manage-users', 'view-payments', 'record-refunds', 'view-audit-log', 'manage-payouts'] as $ability) {
            Gate::define($ability, fn (User $user): bool => $user->role === UserRole::Administrator);
        }

        $this->configureRateLimiting();

        Livewire::addPersistentMiddleware([
            EnsureAccountIsActive::class,
            EnsureUserCanReviewDesignerApplications::class,
            EnsureUserIsDesigner::class,
        ]);
    }

    /**
     * Count each kind of action separately, so being busy in one place never blocks another.
     */
    private function configureRateLimiting(): void
    {
        foreach (['sensitive' => 10, 'actions' => 30] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($attempts)->by(
                ($request->user()?->getAuthIdentifier() ?? $request->ip()).'|'.$request->route()?->getName(),
            ));
        }

        RateLimiter::for('registrations', fn (Request $request): Limit => Limit::perHour(10)->by('register|'.$request->ip()));

        RateLimiter::for('password-reset-emails', fn (Request $request): array => [
            Limit::perMinutes(10, 5)->by('reset-email|'.$request->ip()),
            Limit::perHour(3)->by('reset-email|'.mb_strtolower((string) $request->input('email'))),
        ]);

        RateLimiter::for('password-resets', fn (Request $request): Limit => Limit::perMinutes(10, 10)->by('reset|'.$request->ip()));

        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinutes(10, 5)->by('contact|'.$request->ip()),
            Limit::perDay(10)->by('contact|'.mb_strtolower((string) $request->input('email'))),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
