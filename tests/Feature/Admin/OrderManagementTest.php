<?php

namespace Tests\Feature\Admin;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\UserTypes;
use App\Models\Admin;
use App\Models\CarType;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\User;
use App\Models\Wensh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_pages_require_admin_authentication(): void
    {
        $order = $this->createOrder(User::factory()->create());

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.show', $order))->assertRedirect(route('login'));
    }

    public function test_admin_can_list_orders_and_filter_by_status_and_type(): void
    {
        $customer = User::factory()->create(['name' => 'Customer One']);
        $pendingOrder = $this->createOrder($customer, ['from_address' => 'Pending pickup street']);
        $scheduledOrder = $this->createOrder($customer, [
            'from_address' => 'Scheduled pickup street',
            'type' => 'scheduled',
            'status' => OrderStatus::Accepted,
            'scheduled_day' => '2026-12-10',
            'scheduled_time' => '14:30:00',
        ]);

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee(route('admin.orders.show', $pendingOrder))
            ->assertSee(route('admin.orders.show', $scheduledOrder));

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['status' => 'accepted', 'type' => 'scheduled']))
            ->assertOk()
            ->assertSee('Scheduled pickup street')
            ->assertDontSee('Pending pickup street');
    }

    public function test_admin_can_search_orders_by_number_and_customer(): void
    {
        $first = $this->createOrder(User::factory()->create(['name' => 'Searchable Customer']), ['from_address' => 'First street']);
        $this->createOrder(User::factory()->create(['name' => 'Someone Else']), ['from_address' => 'Second street']);

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['search' => 'Searchable']))
            ->assertOk()
            ->assertSee('First street')
            ->assertDontSee('Second street');

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['search' => '#'.$first->id]))
            ->assertOk()
            ->assertSee('First street')
            ->assertDontSee('Second street');
    }

    public function test_admin_can_search_orders_by_driver_plate_and_address(): void
    {
        $customer = User::factory()->create();
        $withDriver = $this->createOrder($customer, ['from_address' => 'Driver order street']);
        $this->createOrder($customer, ['from_address' => 'Other street', 'to_address' => 'Nasr City']);
        $wensh = Wensh::query()->create([
            'full_name' => 'Plate Driver',
            'phone_code' => '+20',
            'phone' => '1000000009',
            'truck_plate_number' => 'XYZ 987',
            'verification_status' => 'approved',
        ]);
        $this->createOffer($withDriver, $customer, $wensh, UserTypes::Wensh, OfferStatus::Pending, 120);

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['search' => 'XYZ 987']))
            ->assertOk()
            ->assertSee('Driver order street')
            ->assertDontSee('Other street');

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['search' => 'Nasr']))
            ->assertOk()
            ->assertSee('Other street')
            ->assertDontSee('Driver order street');
    }

    public function test_admin_can_filter_orders_by_price_offers_and_dates(): void
    {
        $customer = User::factory()->create();
        $cheapWithoutOffers = $this->createOrder($customer, ['from_address' => 'Cheap street', 'driver_price' => 50]);
        $expensiveWithOffer = $this->createOrder($customer, ['from_address' => 'Expensive street', 'driver_price' => 500]);
        $this->createOffer($expensiveWithOffer, $customer, null, UserTypes::User, OfferStatus::Accepted, 500);
        $cheapWithoutOffers->forceFill(['created_at' => '2026-01-15 10:00:00'])->save();

        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['price_min' => 100]))
            ->assertOk()
            ->assertSee('Expensive street')
            ->assertDontSee('Cheap street');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['offers' => 'without']))
            ->assertOk()
            ->assertSee('Cheap street')
            ->assertDontSee('Expensive street');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['offers' => 'accepted']))
            ->assertOk()
            ->assertSee('Expensive street')
            ->assertDontSee('Cheap street');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['date_from' => '2026-01-01', 'date_to' => '2026-01-31']))
            ->assertOk()
            ->assertSee('Cheap street')
            ->assertDontSee('Expensive street');
    }

    public function test_orders_index_paginates_and_keeps_filters_in_page_links(): void
    {
        $customer = User::factory()->create();
        foreach (range(1, 16) as $number) {
            $this->createOrder($customer, ['from_address' => "Street {$number}", 'type' => 'scheduled', 'scheduled_day' => '2026-12-10']);
        }

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['type' => 'scheduled']))
            ->assertOk()
            ->assertSee('id="orders-results"', false)
            ->assertSee('type=scheduled&amp;page=2', false)
            ->assertDontSee('Street 1<', false);

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['type' => 'scheduled', 'page' => 2]))
            ->assertOk()
            ->assertSee('Street 1<', false)
            ->assertDontSee('Street 16<', false);
    }

    public function test_orders_index_rejects_inverted_price_range(): void
    {
        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['price_min' => 200, 'price_max' => 100]))
            ->assertSessionHasErrors('price_max');
    }

    public function test_orders_index_rejects_unknown_status_filter(): void
    {
        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.index', ['status' => 'unknown']))
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_view_order_details_with_map_schedule_and_offers(): void
    {
        $customer = User::factory()->create(['name' => 'Map Customer']);
        $order = $this->createOrder($customer, [
            'type' => 'scheduled',
            'status' => OrderStatus::Accepted,
            'scheduled_day' => '2026-12-10',
            'scheduled_time' => '14:30:00',
        ]);
        $wensh = Wensh::query()->create([
            'full_name' => 'Accepted Driver',
            'phone_code' => '+20',
            'phone' => '1000000001',
            'truck_plate_number' => 'ABC 123',
            'verification_status' => 'approved',
        ]);
        $this->createOffer($order, $customer, null, UserTypes::User, OfferStatus::Rejected, 100);
        $this->createOffer($order, $customer, $wensh, UserTypes::Wensh, OfferStatus::Accepted, 140);

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('id="order-map"', false)
            ->assertSee('data-from-lat="30.0444000"', false)
            ->assertSee('data-to-lat="30.0500000"', false)
            ->assertSee('Map Customer')
            ->assertSee('Accepted Driver')
            ->assertSee('ABC 123')
            ->assertSee('02:30 PM')
            ->assertSee('140.00');
    }

    public function test_order_details_return_not_found_for_missing_order(): void
    {
        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.orders.show', 999))
            ->assertNotFound();
    }

    private function createAdmin(): Admin
    {
        return Admin::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => 'password'],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrder(User $customer, array $attributes = []): Order
    {
        $carType = CarType::query()->firstOrCreate(['name_ar' => 'ونش', 'name_en' => 'Winch']);

        return Order::query()->create([
            'user_id' => $customer->id,
            'car_type_id' => $carType->id,
            'from_address' => 'Origin',
            'from_latitude' => 30.0444,
            'from_longitude' => 31.2357,
            'to_address' => 'Destination',
            'to_latitude' => 30.0500,
            'to_longitude' => 31.2400,
            'type' => 'normal',
            'status' => OrderStatus::Pending,
            'payment_methods' => 'cash',
            'price' => 100,
            'driver_price' => 110,
            ...$attributes,
        ]);
    }

    private function createOffer(Order $order, User $customer, ?Wensh $wensh, UserTypes $madeFrom, OfferStatus $status, float $price): OrderOffer
    {
        return OrderOffer::query()->create([
            'order_id' => $order->id,
            'type' => $order->type,
            'made_from' => $madeFrom,
            'price' => $price,
            'fees' => 0,
            'driver_price' => $price,
            'status' => $status,
            'user_id' => $customer->id,
            'wensh_id' => $wensh?->id,
        ]);
    }
}
