<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CustomRequestStatus;
use App\Enums\IssueStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $attributes */
    #[DataProvider('unfinishedOrders')]
    public function test_customers_and_designers_with_unfinished_orders_cannot_delete_their_accounts(array $attributes): void
    {
        [$customer, $profile] = $this->order($attributes);

        foreach ([$customer, $profile->user] as $user) {
            $this->deleteAccount($user)->assertHasErrors('password');
            $this->assertModelExists($user);
        }
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function unfinishedOrders(): array
    {
        return [
            'waiting for payment' => [['status' => OrderStatus::AwaitingPayment]],
            'being made' => [['status' => OrderStatus::Processing]],
            'still inside the report period' => [['status' => OrderStatus::Delivered, 'report_window_ends_at' => CarbonImmutable::now()->addWeek()]],
        ];
    }

    public function test_an_open_problem_report_keeps_the_account(): void
    {
        [$customer, , $designerOrder] = $this->order(['status' => OrderStatus::Delivered]);
        OrderIssue::factory()->create(['order_id' => $designerOrder->order_id, 'designer_order_id' => $designerOrder->id, 'status' => IssueStatus::AwaitingDesigner]);

        $this->deleteAccount($customer)->assertHasErrors('password');
    }

    public function test_an_open_custom_request_keeps_both_accounts(): void
    {
        $profile = $this->designerProfile();
        $request = CustomRequest::factory()->for($profile, 'designerProfile')->create(['status' => CustomRequestStatus::InProduction]);

        $this->deleteAccount($request->user)->assertHasErrors('password');
        $this->deleteAccount($profile->user)->assertHasErrors('password');
        $this->assertModelExists($request);
    }

    public function test_finished_orders_do_not_block_deletion(): void
    {
        [$customer, , $designerOrder] = $this->order(['status' => OrderStatus::Delivered, 'report_window_ends_at' => now()->subDay()]);

        $this->deleteAccount($customer)->assertHasNoErrors();

        $this->assertModelMissing($customer);
        $this->assertModelExists($designerOrder);
    }

    public function test_team_accounts_cannot_delete_themselves(): void
    {
        $administrator = User::factory()->administrator()->create();

        $this->deleteAccount($administrator)->assertHasErrors('password');
        $this->assertModelExists($administrator);
    }

    private function deleteAccount(User $user): mixed
    {
        return Livewire::actingAs($user)->test('pages::settings.delete-user-modal')->set('password', 'password')->call('deleteUser');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{User, DesignerProfile, DesignerOrder}
     */
    private function order(array $attributes): array
    {
        $customer = User::factory()->create();
        $profile = $this->designerProfile();
        $order = Order::factory()->for($customer)->create(['payment_status' => PaymentStatus::Paid]);
        $designerOrder = DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create($attributes);

        return [$customer, $profile, $designerOrder];
    }

    private function designerProfile(): DesignerProfile
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Stitches',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => null,
            'instagram_handle' => null,
        ]);

        return app(ReviewDesignerApplication::class)->approve($application, User::factory()->administrator()->create());
    }
}
