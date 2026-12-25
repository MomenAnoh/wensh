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

class OrderOfferNegotiationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    public function test_user_counter_offer_goes_to_the_wensh_of_the_chosen_offer_only(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $firstWensh = $this->createWensh();
        $secondWensh = $this->createWensh();
        $firstWenshOffer = $this->createOffer($order, UserTypes::Wensh, $firstWensh);
        $secondWenshOffer = $this->createOffer($order, UserTypes::Wensh, $secondWensh);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/user/order/offers', [
                'offer_id' => $firstWenshOffer->id,
                'price' => 470,
            ])
            ->assertCreated()
            ->assertJsonPath('data.made_from', UserTypes::User->value)
            ->assertJsonPath('data.wensh_id', $firstWensh->id);

        $this->assertSame(OfferStatus::Rejected, $firstWenshOffer->fresh()->status);
        $this->assertSame(OfferStatus::Pending, $secondWenshOffer->fresh()->status);
        Http::assertSent(fn ($request): bool => $request['room'] === 'wensh_'.$firstWensh->id);
    }

    public function test_user_cannot_counter_its_own_offer(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $userOffer = $this->createOffer($order, UserTypes::User, $this->createWensh());

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/user/order/offers', ['offer_id' => $userOffer->id, 'price' => 470])
            ->assertUnprocessable();
    }

    public function test_user_cannot_counter_a_closed_offer(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $offer = $this->createOffer($order, UserTypes::Wensh, $this->createWensh(), OfferStatus::Rejected);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/user/order/offers', ['offer_id' => $offer->id, 'price' => 470])
            ->assertUnprocessable();
    }

    public function test_user_cannot_counter_an_offer_on_another_users_order(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $offer = $this->createOffer($order, UserTypes::Wensh, $this->createWensh());

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/api/v1/user/order/offers', ['offer_id' => $offer->id, 'price' => 470])
            ->assertNotFound();
    }

    public function test_wensh_reply_replaces_its_previous_negotiation_offers_only(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $wensh = $this->createWensh();
        $otherWensh = $this->createWensh();
        $openingOffer = $this->createOffer($order, UserTypes::User);
        $userCounter = $this->createOffer($order, UserTypes::User, $wensh);
        $otherWenshOffer = $this->createOffer($order, UserTypes::Wensh, $otherWensh);

        $this->actingAs($wensh, 'wensh')
            ->postJson('/api/v1/driver/offers', ['order_id' => $order->id, 'price' => 490])
            ->assertCreated()
            ->assertJsonPath('data.wensh_id', $wensh->id);

        $this->assertSame(OfferStatus::Rejected, $userCounter->fresh()->status);
        $this->assertSame(OfferStatus::Pending, $openingOffer->fresh()->status);
        $this->assertSame(OfferStatus::Pending, $otherWenshOffer->fresh()->status);
    }

    public function test_user_can_list_the_offers_exchanged_with_one_wensh_on_an_order(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $wensh = $this->createWensh();
        [$wenshOffer, $userCounter] = $this->createNegotiation($order, $wensh);

        $this->actingAs($user, 'api')
            ->getJson("/api/v1/user/orders/{$order->id}/wenshes/{$wensh->id}/offers")
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.data.0.id', $userCounter->id)
            ->assertJsonPath('data.data.0.made_from', UserTypes::User->value)
            ->assertJsonPath('data.data.1.id', $wenshOffer->id)
            ->assertJsonPath('data.data.1.status', OfferStatus::Rejected->value);
    }

    public function test_user_cannot_list_the_negotiation_of_another_users_order(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $wensh = $this->createWensh();
        $this->createNegotiation($order, $wensh);

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson("/api/v1/user/orders/{$order->id}/wenshes/{$wensh->id}/offers")
            ->assertNotFound();
    }

    public function test_wensh_can_list_only_its_own_negotiation_on_an_order(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $wensh = $this->createWensh();
        [$wenshOffer, $userCounter] = $this->createNegotiation($order, $wensh);

        $this->actingAs($wensh, 'wensh')
            ->getJson("/api/v1/driver/orders/{$order->id}/offers")
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.data.0.id', $userCounter->id)
            ->assertJsonPath('data.data.1.id', $wenshOffer->id);
    }

    public function test_wensh_gets_not_found_for_the_negotiation_of_a_missing_order(): void
    {
        $this->actingAs($this->createWensh(), 'wensh')
            ->getJson('/api/v1/driver/orders/999999/offers')
            ->assertNotFound();
    }

    public function test_negotiation_offers_require_authentication(): void
    {
        $this->getJson('/api/v1/user/orders/1/wenshes/1/offers')->assertUnauthorized();
        $this->getJson('/api/v1/driver/orders/1/offers')->assertForbidden();
    }

    /**
     * A Wensh offer answered by a user counter, next to offers that belong to other negotiations.
     *
     * @return array{0: OrderOffer, 1: OrderOffer}
     */
    private function createNegotiation(Order $order, Wensh $wensh): array
    {
        $this->createOffer($order, UserTypes::User);
        $wenshOffer = $this->createOffer($order, UserTypes::Wensh, $wensh, OfferStatus::Rejected);
        $userCounter = $this->createOffer($order, UserTypes::User, $wensh);
        $this->createOffer($order, UserTypes::Wensh, $this->createWensh());
        $this->createOffer($this->createOrder($order->user), UserTypes::Wensh, $wensh);

        return [$wenshOffer, $userCounter];
    }

    private function createOrder(User $user): Order
    {
        $carType = CarType::query()->firstOrCreate([
            'name_ar' => 'ونش',
            'name_en' => 'Winch',
        ]);

        return Order::query()->create([
            'user_id' => $user->id,
            'car_type_id' => $carType->id,
            'from_address' => 'Origin',
            'from_latitude' => 30.0444,
            'from_longitude' => 31.2357,
            'to_address' => 'Destination',
            'to_latitude' => 30.0500,
            'to_longitude' => 31.2400,
            'status' => OrderStatus::Pending,
            'payment_methods' => 'cash',
            'price' => 450,
            'driver_price' => 450,
        ]);
    }

    private function createWensh(): Wensh
    {
        return Wensh::query()->create([
            'full_name' => 'Test Wensh',
            'phone_code' => '+20',
            'phone' => '+2010'.fake()->unique()->numerify('########'),
            'verification_status' => 'approved',
        ]);
    }

    private function createOffer(
        Order $order,
        UserTypes $madeFrom,
        ?Wensh $wensh = null,
        OfferStatus $status = OfferStatus::Pending,
    ): OrderOffer {
        return OrderOffer::query()->create([
            'order_id' => $order->id,
            'type' => $order->type,
            'made_from' => $madeFrom,
            'price' => 480,
            'fees' => 5,
            'driver_price' => 504,
            'status' => $status,
            'user_id' => $order->user_id,
            'wensh_id' => $wensh?->id,
        ]);
    }
}
