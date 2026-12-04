<?php

namespace Tests;

use App\Enums\PayoutAccountStatus;
use App\Models\DesignerProfile;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('logging.channels.payments', ['driver' => 'monolog', 'handler' => NullHandler::class]);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Give a designer the bank details they need before they can take orders.
     */
    protected function withPayoutDetails(DesignerProfile $profile): DesignerProfile
    {
        $profile->payoutAccount()->create([
            'bank_code' => '058',
            'bank_name' => 'Guaranty Trust Bank',
            'account_number' => '0123456789',
            'account_last_four' => '6789',
            'account_name' => 'TEST DESIGNER',
            'status' => PayoutAccountStatus::Pending,
        ]);

        return $profile->refresh();
    }
}
