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

class OrderOfferListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_wensh_can_list_only_its_own_offers(): void
    {
        $wensh = $this->createWensh('+201000000101');
        $otherWensh = $this->createWensh('+201000000102');
        $user = User::factory()->create();
        $ownOffer = $this->createOffer($user, $wensh, UserTypes::Wensh);
        $this->createOffer($user, $otherWensh, UserTypes::Wensh);
        $this->createOffer($user, $wensh, UserTypes::User);

        $response = $this->actingAs($wensh, 'wensh')
            ->getJson('/api/v1/driver/offers');

        $response->assertOk()
            ->assertJsonPath('message', 'Wensh offers loaded successfully.')
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.data.0.id', $ownOffer->id);
    }

    public function test_wensh_can_filter_its_offers_by_completed_and_cancelled_orders(): void
    {
        $wensh = $this->createWensh('+201000000106');
        $otherWensh = $this->createWensh('+201000000107');
        $user = User::factory()->create();
        $completedOffer = $this->createOffer($user, $wensh, UserTypes::Wensh, OrderStatus::Completed);
        $cancelledOffer = $this->createOffer($user, $wensh, UserTypes::Wensh, OrderStatus::Cancelled);
        $this->createOffer($user, $wensh, UserTypes::Wensh);
        $this->createOffer($user, $otherWensh, UserTypes::Wensh, OrderStatus::Completed);

        $this->actingAs($wensh, 'wensh')
            ->getJson('/api/v1/driver/offers?filter=completed')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.data.0.id', $completedOffer->id);

        $this->getJson('/api/v1/driver/offers?filter=cancelled')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.data.0.id', $cancelledOffer->id);
    }

    public function test_wensh_offer_filter_rejects_unsupported_values(): void
    {
        $wensh = $this->createWensh('+201000000108');

        $this->actingAs($wensh, 'wensh')
            ->getJson('/api/v1/driver/offers?filter=pending')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filter');
    }

    public function test_wensh_can_list_all_offers_made_by_wenshes(): void
    {
        $wensh = $this->createWensh('+201000000103');
        $otherWensh = $this->createWensh('+201000000104');
        $user = User::factory()->create();
        $firstOffer = $this->createOffer($user, $wensh, UserTypes::Wensh);
        $secondOffer = $this->createOffer($user, $otherWensh, UserTypes::Wensh);
        $this->createOffer($user, $wensh, UserTypes::User);

        $response = $this->actingAs($wensh, 'wensh')
            ->getJson('/api/v1/driver/offers/all');

        $response->assertOk()
            ->assertJsonPath('message', 'Wensh offers loaded successfully.')
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.data.0.id', $secondOffer->id)
            ->assertJsonPath('data.data.1.id', $firstOffer->id);
    }

    public function test_offer_listing_endpoints_require_wensh_authentication(): void
    {
        $this->getJson('/api/v1/driver/offers')->assertUnauthorized();
        $this->getJson('/api/v1/driver/offers/all')->assertUnauthorized();
    }

    public function test_offer_listing_endpoints_require_wensh_approval(): void
    {
        $wensh = $this->createWensh('+201000000105', 'pending');

        $this->actingAs($wensh, 'wensh');

        $this->getJson('/api/v1/driver/offers')->assertForbidden();
        $this->getJson('/api/v1/driver/offers/all')->assertForbidden();
    }

    private function createWensh(string $phone, string $verificationStatus = 'approved'): Wensh
    {
        return Wensh::query()->create([
            'full_name' => 'Test Wensh',
            'phone_code' => '+20',
            'phone' => $phone,
            'verification_status' => $verificationStatus,
        ]);
    }

    private function createOffer(
        User $user,
        Wensh $wensh,
        UserTypes $madeFrom,
        OrderStatus $orderStatus = OrderStatus::Pending,
    ): OrderOffer {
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
            'status' => $orderStatus,
            'payment_methods' => 'cash',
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
            'status' => OfferStatus::Pending,
            'user_id' => $user->id,
            'wensh_id' => $wensh->id,
        ]);
    }
}
