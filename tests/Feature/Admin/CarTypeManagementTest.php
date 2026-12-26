<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\CarType;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarTypeManagementTest extends TestCase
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

    public function test_car_type_management_requires_admin_authentication(): void
    {
        $this->get(route('admin.car-types.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_list_create_update_and_delete_car_types(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.car-types.create'))->assertOk();
        $this->post(route('admin.car-types.store'), ['name_ar' => 'باص', 'name_en' => 'Bus', 'is_active' => '1'])
            ->assertRedirect(route('admin.car-types.index'));
        $carType = CarType::query()->where('name_en', 'Bus')->firstOrFail();

        $this->get(route('admin.car-types.index', ['search' => 'Bus']))->assertOk()->assertSee('باص');
        $this->get(route('admin.car-types.edit', $carType))->assertOk()->assertSee('Bus');

        $this->put(route('admin.car-types.update', $carType), ['name_ar' => 'باص', 'name_en' => 'Coach', 'is_active' => '0'])
            ->assertRedirect(route('admin.car-types.index'));
        $this->assertSame('Coach', $carType->refresh()->name_en);
        $this->assertFalse($carType->is_active);

        $this->delete(route('admin.car-types.destroy', $carType))->assertSessionHasNoErrors();
        $this->assertModelMissing($carType);
    }

    public function test_car_type_names_must_be_unique(): void
    {
        CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus']);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.car-types.store'), ['name_ar' => 'باص', 'name_en' => 'Bus'])
            ->assertSessionHasErrors(['name_ar', 'name_en']);
    }

    public function test_a_car_type_with_orders_cannot_be_deleted(): void
    {
        $carType = CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus']);
        Order::query()->create([
            'user_id' => User::factory()->create()->id, 'car_type_id' => $carType->id,
            'from_latitude' => 30, 'from_longitude' => 31, 'to_latitude' => 30, 'to_longitude' => 31,
            'payment_methods' => 'cash', 'price' => 100, 'driver_price' => 90,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.car-types.destroy', $carType))
            ->assertSessionHasErrors('car_type');
        $this->assertModelExists($carType);
    }

    public function test_deactivated_car_types_are_hidden_from_the_app(): void
    {
        $carType = CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus']);
        $this->getJson(route('api.v1.user.car-types.index'))->assertOk()->assertSee('Bus');

        $this->actingAs($this->admin, 'admin')->patch(route('admin.car-types.toggle-status', $carType));

        $this->getJson(route('api.v1.user.car-types.index'))->assertOk()->assertDontSee('Bus');
    }
}
