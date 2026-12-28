<?php

namespace Tests\Feature\Api;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\UserTypes;
use App\Models\CarType;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\User;
use App\Models\Wensh;
use App\Models\WenshRating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OrderCompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Wensh $wensh;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response(['success' => true])]);
        $this->user = User::factory()->create(['name' => 'Sara', 'profile_photo_path' => 'profile-photos/sara.png']);
        $this->wensh = $this->createWensh('Ali');
    }

    public function test_driver_reports_completion_then_customer_confirms_and_rates(): void
    {
        $offer = $this->createOffer();

        $this->requestCompletion($offer)
            ->assertOk()
            ->assertJsonPath('data.offer_status', 'pending_user_completion')
            ->assertJsonPath('data.order_status', 'pending_user_completion');
        Http::assertSent(fn (Request $request): bool => $request['event'] === 'completion_requested'
            && $request['room'] === 'user_'.$this->user->id);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/user/orders?filter=current')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $offer->order_id);

        $this->confirmCompletion($offer, ['rating' => 4, 'comment' => 'Good'])
            ->assertOk()
            ->assertJsonPath('data.offer_status', 'completed')
            ->assertJsonPath('data.order_status', 'completed');

        $this->assertSame(OfferStatus::Completed, $offer->refresh()->status);
        $this->assertSame(OrderStatus::Completed, $offer->order->status);
        $this->assertSame(4.0, $this->wensh->averageRating());
        Http::assertSent(fn (Request $request): bool => $request['event'] === 'order_completed'
            && $request['room'] === 'wensh_'.$this->wensh->id);
    }

    public function test_rating_is_optional_but_must_be_valid(): void
    {
        $offer = $this->createOffer(OfferStatus::PendingUserCompletion, OrderStatus::PendingUserCompletion);

        $this->confirmCompletion($offer, ['rating' => 6])->assertUnprocessable();
        $this->confirmCompletion($offer, ['comment' => 'No stars'])->assertUnprocessable();
        $this->confirmCompletion($offer)->assertOk();

        $this->assertDatabaseCount('wensh_ratings', 0);
    }

    public function test_customer_cannot_confirm_before_the_driver_reports_completion_or_twice(): void
    {
        $offer = $this->createOffer();

        $this->confirmCompletion($offer)->assertUnprocessable();
        $this->assertSame(OrderStatus::Accepted, $offer->order->refresh()->status);

        $this->requestCompletion($offer)->assertOk();
        $this->confirmCompletion($offer, ['rating' => 5])->assertOk();
        $this->confirmCompletion($offer, ['rating' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('wensh_ratings', 1);
    }

    public function test_driver_cannot_report_completion_of_an_offer_that_was_not_accepted(): void
    {
        $offer = $this->createOffer(OfferStatus::Pending, OrderStatus::Pending);

        $this->requestCompletion($offer)->assertUnprocessable();
    }

    public function test_only_the_two_parties_can_complete_the_order(): void
    {
        $offer = $this->createOffer();

        $this->actingAs($this->createWensh('Other'), 'wensh')
            ->patchJson("/api/v1/driver/offers/{$offer->id}/request-completion")
            ->assertNotFound();

        $this->requestCompletion($offer)->assertOk();
        $this->actingAs(User::factory()->create(), 'api')
            ->patchJson("/api/v1/user/order/offers/{$offer->id}/confirm-completion")
            ->assertNotFound();
    }

    public function test_an_unreachable_socket_server_does_not_fail_the_request(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::failedConnection()]);

        $this->requestCompletion($this->createOffer())->assertOk();
    }

    public function test_offers_include_short_summaries_of_both_parties(): void
    {
        $offer = $this->createOffer();
        $this->rate(5);
        $this->rate(4);

        $responses = [
            'data.data.0' => $this->actingAs($this->wensh, 'wensh')->getJson("/api/v1/driver/orders/{$offer->order_id}/offers"),
            'data' => $this->getJson("/api/v1/driver/offers/{$offer->id}"),
            'data.offers.0' => $this->actingAs($this->user, 'api')->getJson("/api/v1/user/orders/{$offer->order_id}"),
        ];

        foreach ($responses as $path => $response) {
            $response->assertOk();
            $this->assertSame(['id', 'name', 'photo_url'], array_keys($response->json("{$path}.user")));
            $this->assertSame('Sara', $response->json("{$path}.user.name"));
            $this->assertStringContainsString('profile-photos/sara.png', $response->json("{$path}.user.photo_url"));
            $this->assertEquals(
                ['id' => $this->wensh->id, 'name' => 'Ali', 'photo_url' => null, 'rating' => 4.5],
                $response->json("{$path}.wensh"),
            );
        }
    }

    public function test_socket_payload_does_not_expose_private_details(): void
    {
        $this->requestCompletion($this->createOffer())->assertOk();

        Http::assertSent(fn (Request $request): bool => array_keys($request['data']['offer_data']['user']) === ['id', 'name', 'photo_url']
            && array_keys($request['data']['offer_data']['wensh']) === ['id', 'name', 'photo_url', 'rating']
            && $request['data']['offer_data']['wensh']['rating'] === null);
    }

    public function test_listing_offers_does_not_query_once_per_offer(): void
    {
        $this->createOffer();
        $this->actingAs($this->wensh, 'wensh');
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/driver/offers/all')->assertOk();

            return count(DB::getQueryLog());
        };

        $withOne = $countQueries();
        $this->createOffer();
        $this->createOffer();

        $this->assertSame($withOne, $countQueries());
    }

    private function requestCompletion(OrderOffer $offer): TestResponse
    {
        return $this->actingAs($this->wensh, 'wensh')
            ->patchJson("/api/v1/driver/offers/{$offer->id}/request-completion");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function confirmCompletion(OrderOffer $offer, array $data = []): TestResponse
    {
        return $this->actingAs($this->user, 'api')
            ->patchJson("/api/v1/user/order/offers/{$offer->id}/confirm-completion", $data);
    }

    private function rate(int $rating): void
    {
        WenshRating::query()->create([
            'order_id' => $this->createOffer()->order_id,
            'wensh_id' => $this->wensh->id,
            'user_id' => $this->user->id,
            'rating' => $rating,
        ]);
    }

    private function createWensh(string $name): Wensh
    {
        return Wensh::query()->create([
            'full_name' => $name,
            'phone_code' => '+20',
            'phone' => fake()->unique()->numerify('10########'),
            'verification_status' => 'approved',
        ]);
    }

    private function createOffer(
        OfferStatus $offerStatus = OfferStatus::Accepted,
        OrderStatus $orderStatus = OrderStatus::Accepted,
    ): OrderOffer {
        $carType = CarType::query()->firstOrCreate(['name_ar' => 'ونش', 'name_en' => 'Winch']);
        $order = Order::query()->create([
            'user_id' => $this->user->id,
            'car_type_id' => $carType->id,
            'type' => 'normal',
            'from_latitude' => 30.0444,
            'from_longitude' => 31.2357,
            'to_latitude' => 30.05,
            'to_longitude' => 31.24,
            'status' => $orderStatus,
            'payment_methods' => 'cash',
            'price' => 100,
            'driver_price' => 100,
        ]);

        return OrderOffer::query()->create([
            'order_id' => $order->id,
            'type' => 'normal',
            'made_from' => UserTypes::Wensh,
            'price' => 100,
            'fees' => 5,
            'driver_price' => 105,
            'status' => $offerStatus,
            'user_id' => $this->user->id,
            'wensh_id' => $this->wensh->id,
        ]);
    }
}
