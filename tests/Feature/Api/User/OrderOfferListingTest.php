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
use Tests\TestCase;

class OrderOfferListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_gets_only_wensh_offers_on_own_order(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $firstWenshOffer = $this->createOffer($order, UserTypes::Wensh);
        $secondWenshOffer = $this->createOffer($order, UserTypes::Wensh);
        $this->createOffer($order, UserTypes::User);
        $this->createOffer($this->createOrder($user), UserTypes::Wensh);

        $this->actingAs($user, 'api')
            ->getJson("/api/v1/user/orders/{$order->id}/offers")
            ->assertOk()
            ->assertJsonPath('message', 'Wensh offers loaded successfully.')
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('data.data.0.id', $secondWenshOffer->id)
            ->assertJsonPath('data.data.1.id', $firstWenshOffer->id)
            ->assertJsonPath('data.data.0.price', 130.0)
            ->assertJsonPath('data.data.0.price_difference', 30.0)
            ->assertJsonPath('data.data.0.wensh.plate_number', 'ر ع ب 7310')
            ->assertJsonPath('data.data.0.distance_km', fn (float $distance): bool => $distance > 0)
            ->assertJsonPath('data.data.0.arrival_minutes', fn (int $minutes): bool => $minutes >= 1)
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.meta.per_page', 15);
    }

    public function test_user_cannot_list_offers_on_another_users_order(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $this->createOffer($order, UserTypes::Wensh);

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson("/api/v1/user/orders/{$order->id}/offers")
            ->assertNotFound();
    }

    public function test_guest_cannot_list_order_offers(): void
    {
        $order = $this->createOrder(User::factory()->create());

        $this->getJson("/api/v1/user/orders/{$order->id}/offers")
            ->assertUnauthorized();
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
            'price' => 100,
            'driver_price' => 100,
        ]);
    }

    private function createOffer(Order $order, UserTypes $madeFrom): OrderOffer
    {
        $wensh = Wensh::query()->create([
            'full_name' => 'Test Wensh',
            'phone_code' => '+20',
            'phone' => '+2010'.fake()->unique()->numerify('########'),
            'verification_status' => 'approved',
            'truck_plate_number' => 'ر ع ب 7310',
            'current_latitude' => 30.0600,
            'current_longitude' => 31.2500,
        ]);

        return OrderOffer::query()->create([
            'order_id' => $order->id,
            'type' => $order->type,
            'made_from' => $madeFrom,
            'price' => 130,
            'fees' => 5,
            'driver_price' => 136.5,
            'status' => OfferStatus::Pending,
            'user_id' => $order->user_id,
            'wensh_id' => $madeFrom === UserTypes::Wensh ? $wensh->id : null,
        ]);
    }
}
