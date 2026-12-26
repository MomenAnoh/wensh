<?php

namespace Tests\Feature\Admin;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\CarType;
use App\Models\Order;
use App\Models\User;
use App\Models\Wensh;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $this->withSession(['admin_locale' => 'en']);
    }

    public function test_placing_an_order_notifies_the_admins(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        $user = User::factory()->create(['name' => 'Sara']);
        $carType = CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus']);

        $this->actingAs($user, 'api')->postJson(route('api.v1.user.order.store'), [
            'car_type_id' => $carType->id, 'type' => 'normal', 'payment_methods' => 'cash', 'price' => 100,
            'from_address' => 'A', 'from_latitude' => 30, 'from_longitude' => 31,
            'to_address' => 'B', 'to_latitude' => 30.1, 'to_longitude' => 31.1,
        ])->assertCreated();

        $order = Order::query()->firstOrFail();
        $notification = $this->admin->unreadNotifications()->firstOrFail();
        $this->assertSame('order_created', $notification->data['kind']);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee("Order #{$order->id} from Sara");

        $this->post(route('admin.notifications.open', $notification->id))
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_driver_registration_notifies_the_admins(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $wensh = Wensh::query()->create(['phone_code' => '+20', 'phone' => '1000000001']);

        $this->actingAs($wensh, 'wensh')->post(route('api.v1.driver.auth.register'), [
            'full_name' => 'Ali Driver', 'truck_plate_number' => 'ABC 123', 'coverage_radius_km' => 20,
            'photo' => UploadedFile::fake()->image('a.png'),
            'license_image' => UploadedFile::fake()->image('b.png'),
            'truck_image' => UploadedFile::fake()->image('c.png'),
        ])->assertOk();

        $this->assertSame('Ali Driver', $this->admin->notifications()->firstOrFail()->data['details']['name']);
        $this->assertDatabaseHas('activity_logs', ['category' => 'drivers', 'event' => 'registered', 'causer_name' => 'Ali Driver']);
    }

    public function test_a_successful_online_payment_is_logged_and_notified(): void
    {
        $user = User::factory()->create();
        $carType = CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus']);
        $order = Order::query()->create([
            'user_id' => $user->id, 'car_type_id' => $carType->id, 'status' => OrderStatus::PendingForPayed,
            'from_latitude' => 30, 'from_longitude' => 31, 'to_latitude' => 30, 'to_longitude' => 31,
            'payment_methods' => 'online', 'price' => 100, 'driver_price' => 90,
        ]);
        $order->offers()->create([
            'user_id' => $user->id, 'type' => 'normal', 'made_from' => 'user', 'price' => 100, 'fees' => 0,
            'driver_price' => 90, 'status' => OfferStatus::PendingForPayed,
        ]);

        $this->post(URL::temporarySignedRoute('payment-simulator.complete', now()->addMinute(), ['order' => $order->id, 'result' => 'success']))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['category' => 'payments', 'event' => 'payment_succeeded', 'subject_id' => $order->id]);
        $this->assertSame('payment_received', $this->admin->notifications()->firstOrFail()->data['kind']);
    }

    public function test_feed_returns_the_live_counters(): void
    {
        Wensh::query()->create(['full_name' => 'A', 'phone_code' => '+20', 'phone' => '1000000001'])
            ->forceFill(['verification_status' => 'approved'])->save();
        $pending = Wensh::query()->create(['full_name' => 'B', 'phone_code' => '+20', 'phone' => '1000000002']);
        app(AdminNotificationService::class)->driverRegistered($pending);

        $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.notifications.feed'))
            ->assertOk()
            ->assertJsonPath('counters.verified_drivers', 1)
            ->assertJsonPath('counters.pending_drivers', 1)
            ->assertJsonPath('counters.unread_notifications', 1);

        $this->post(route('admin.notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    public function test_an_admin_cannot_open_another_admins_notification(): void
    {
        $other = Admin::query()->create(['name' => 'Other', 'email' => 'other@example.com', 'password' => 'password']);
        $wensh = Wensh::query()->create(['full_name' => 'B', 'phone_code' => '+20', 'phone' => '1000000002']);
        app(AdminNotificationService::class)->driverRegistered($wensh);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.notifications.open', $other->notifications()->firstOrFail()->id))
            ->assertNotFound();
    }
}
