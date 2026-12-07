<?php

namespace Tests\Feature\Api\User;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\UserTypes;
use App\Models\CarType;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\User;
use App\Models\Wensh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderOfferAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    public function test_user_accepting_wensh_offer_on_cash_order_accepts_offer_and_order(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::Wensh, 'cash');
        $otherOffer = $this->createOffer($user, UserTypes::Wensh, 'cash', $offer->order);

        $this->actingAs($user, 'api')
            ->patchJson("/api/v1/user/order/offers/{$offer->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.offer_status', OfferStatus::Accepted->value)
            ->assertJsonPath('data.order_status', OrderStatus::Accepted->value);

        $this->assertSame(OrderStatus::Accepted, $offer->order->fresh()->status);
        $this->assertSame(OfferStatus::Rejected, $otherOffer->fresh()->status);
    }

    public function test_user_accepting_wensh_offer_on_online_order_waits_for_payment(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::Wensh, 'online');

        $this->actingAs($user, 'api')
            ->patchJson("/api/v1/user/order/offers/{$offer->id}/accept")
            ->assertOk()
            ->assertJsonPath('message', 'Offer accepted. Waiting for payment.')
            ->assertJsonPath('data.offer_status', OfferStatus::PendingForPayed->value)
            ->assertJsonPath('data.order_status', OrderStatus::PendingForPayed->value);
    }

    public function test_user_cannot_accept_its_own_offer(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::User, 'cash');

        $this->actingAs($user, 'api')
            ->patchJson("/api/v1/user/order/offers/{$offer->id}/accept")
            ->assertUnprocessable();

        $this->assertSame(OfferStatus::Pending, $offer->fresh()->status);
    }

    public function test_user_cannot_accept_offer_on_another_users_order(): void
    {
        $offer = $this->createOffer(User::factory()->create(), UserTypes::Wensh, 'cash');

        $this->actingAs(User::factory()->create(), 'api')
            ->patchJson("/api/v1/user/order/offers/{$offer->id}/accept")
            ->assertNotFound();
    }

    public function test_wensh_accepting_user_offer_on_online_order_waits_for_payment(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::User, 'online');

        $this->actingAs($offer->wensh, 'wensh')
            ->patchJson("/api/v1/driver/offers/{$offer->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.offer_status', OfferStatus::PendingForPayed->value)
            ->assertJsonPath('data.order_status', OrderStatus::PendingForPayed->value);
    }

    public function test_wensh_accepting_user_offer_on_cash_order_accepts_it(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::User, 'cash');

        $this->actingAs($offer->wensh, 'wensh')
            ->patchJson("/api/v1/driver/offers/{$offer->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.offer_status', OfferStatus::Accepted->value)
            ->assertJsonPath('data.order_status', OrderStatus::Accepted->value);
    }

    public function test_user_can_pay_offer_waiting_for_payment(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::Wensh, 'online', status: OfferStatus::PendingForPayed);
        $offer->order->update(['status' => OrderStatus::PendingForPayed]);

        $this->actingAs($user, 'api')
            ->postJson("/api/v1/user/order/offers/{$offer->id}/pay")
            ->assertOk()
            ->assertJsonPath('message', 'Offer paid successfully.')
            ->assertJsonPath('data.offer_status', OfferStatus::Accepted->value)
            ->assertJsonPath('data.order_status', OrderStatus::Accepted->value);
    }

    public function test_user_cannot_pay_offer_not_waiting_for_payment(): void
    {
        $user = User::factory()->create();
        $offer = $this->createOffer($user, UserTypes::Wensh, 'online');

        $this->actingAs($user, 'api')
            ->postJson("/api/v1/user/order/offers/{$offer->id}/pay")
            ->assertUnprocessable();
    }

    public function test_user_cannot_pay_offer_on_another_users_order(): void
    {
        $offer = $this->createOffer(User::factory()->create(), UserTypes::Wensh, 'online', status: OfferStatus::PendingForPayed);
        $offer->order->update(['status' => OrderStatus::PendingForPayed]);

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson("/api/v1/user/order/offers/{$offer->id}/pay")
            ->assertNotFound();

        $this->assertSame(OfferStatus::PendingForPayed, $offer->fresh()->status);
    }

    private function createOffer(
        User $user,
        UserTypes $madeFrom,
        string $paymentMethod,
        ?Order $order = null,
        OfferStatus $status = OfferStatus::Pending,
    ): OrderOffer {
        $wensh = Wensh::query()->create([
            'full_name' => 'Test Wensh',
            'phone_code' => '+20',
            'phone' => '+2010'.fake()->unique()->numerify('########'),
            'verification_status' => 'approved',
        ]);
        $carType = CarType::query()->firstOrCreate([
            'name_ar' => 'ونش',
            'name_en' => 'Winch',
        ]);
        $order ??= Order::query()->create([
            'user_id' => $user->id,
            'car_type_id' => $carType->id,
            'from_address' => 'Origin',
            'from_latitude' => 30.0444,
            'from_longitude' => 31.2357,
            'to_address' => 'Destination',
            'to_latitude' => 30.0500,
            'to_longitude' => 31.2400,
            'status' => OrderStatus::Pending,
            'payment_methods' => $paymentMethod,
            'price' => 100,
            'driver_price' => 100,
        ]);

        return OrderOffer::query()->create([
            'order_id' => $order->id,
            'type' => $order->type,
            'made_from' => $madeFrom,
            'price' => 100,
            'fees' => 5,
            'driver_price' => 105,
            'status' => $status,
            'user_id' => $user->id,
            'wensh_id' => $wensh->id,
        ]);
    }
}
