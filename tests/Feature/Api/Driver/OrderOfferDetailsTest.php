<?php

namespace Tests\Feature\Api\Driver;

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

class OrderOfferDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_wensh_can_view_its_offer_details(): void
    {
        $wensh = $this->createWensh();
        $offer = $this->createOffer($wensh);

        $this->actingAs($wensh, 'wensh')
            ->getJson("/api/v1/driver/offers/{$offer->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Offer details loaded successfully.')
            ->assertJsonPath('data.id', $offer->id)
            ->assertJsonPath('data.order_id', $offer->order_id)
            ->assertJsonPath('data.is_scheduled', false)
            ->assertJsonPath('data.schedule', 'Instant')
            ->assertJsonPath('data.from.address', 'Origin')
            ->assertJsonPath('data.to.address', 'Destination')
            ->assertJsonPath('data.distance_km', 0.74)
            ->assertJsonPath('data.delivery_price', '100.00')
            ->assertJsonPath('data.app_fee_percentage', '5.00')
            ->assertJsonPath('data.app_fee_amount', 5)
            ->assertJsonPath('data.driver_price', '105.00');
    }

    public function test_instant_label_is_translated(): void
    {
        $wensh = $this->createWensh();
        $offer = $this->createOffer($wensh);

        $this->actingAs($wensh, 'wensh')
            ->withHeader('Accept-Language', 'ar')
            ->getJson("/api/v1/driver/offers/{$offer->id}")
            ->assertOk()
            ->assertJsonPath('data.schedule', 'فوري');
    }

    public function test_wensh_can_view_scheduled_offer_details(): void
    {
        $wensh = $this->createWensh();
        $offer = $this->createOffer($wensh, [
            'type' => 'scheduled',
            'scheduled_day' => '2026-12-20',
            'scheduled_time' => '14:30:00',
        ]);

        $this->actingAs($wensh, 'wensh')
            ->getJson("/api/v1/driver/offers/{$offer->id}")
            ->assertOk()
            ->assertJsonPath('data.is_scheduled', true)
            ->assertJsonPath('data.schedule.day', '2026-12-20')
            ->assertJsonPath('data.schedule.time', '14:30');
    }

    public function test_wensh_can_view_open_offer_without_assigned_wensh(): void
    {
        $offer = $this->createOffer(null);

        $this->actingAs($this->createWensh(), 'wensh')
            ->getJson("/api/v1/driver/offers/{$offer->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $offer->id);
    }

    public function test_wensh_cannot_view_another_wensh_offer(): void
    {
        $offer = $this->createOffer($this->createWensh());

        $this->actingAs($this->createWensh(), 'wensh')
            ->getJson("/api/v1/driver/offers/{$offer->id}")
            ->assertNotFound();
    }

    public function test_offer_details_require_wensh_authentication(): void
    {
        $offer = $this->createOffer($this->createWensh());

        $this->getJson("/api/v1/driver/offers/{$offer->id}")->assertUnauthorized();
    }

    public function test_offer_details_require_wensh_approval(): void
    {
        $offer = $this->createOffer($this->createWensh());

        $this->actingAs($this->createWensh('pending'), 'wensh')
            ->getJson("/api/v1/driver/offers/{$offer->id}")
            ->assertForbidden();
    }

    private function createWensh(string $verificationStatus = 'approved'): Wensh
    {
        return Wensh::query()->create([
            'full_name' => 'Test Wensh',
            'phone_code' => '+20',
            'phone' => '+2010'.fake()->unique()->numerify('########'),
            'verification_status' => $verificationStatus,
        ]);
    }

    /**
     * @param  array<string, mixed>  $orderAttributes
     */
    private function createOffer(?Wensh $wensh, array $orderAttributes = []): OrderOffer
    {
        $user = User::factory()->create();
        $carType = CarType::query()->firstOrCreate([
            'name_ar' => 'ونش',
            'name_en' => 'Winch',
        ]);
        $order = Order::query()->create([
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
            ...$orderAttributes,
        ]);

        return OrderOffer::query()->create([
            'order_id' => $order->id,
            'type' => $order->type,
            'made_from' => UserTypes::Wensh,
            'price' => 100,
            'fees' => 5,
            'driver_price' => 105,
            'status' => OfferStatus::Pending,
            'user_id' => $user->id,
            'wensh_id' => $wensh?->id,
        ]);
    }
}
