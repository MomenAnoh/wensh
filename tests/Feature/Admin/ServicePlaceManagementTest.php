<?php

namespace Tests\Feature\Admin;

use App\Enums\ServicePlaceType;
use App\Models\Admin;
use App\Models\ServicePlace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServicePlaceManagementTest extends TestCase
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

    public function test_service_place_management_requires_admin_authentication(): void
    {
        $this->get(route('admin.service-places.index'))->assertRedirect(route('login'));
        $this->post(route('admin.service-places.store'), $this->validData())->assertRedirect(route('login'));
        $this->assertDatabaseCount('service_places', 0);
    }

    public function test_admin_can_create_update_and_delete_a_place(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.service-places.create'))->assertOk();
        $this->post(route('admin.service-places.store'), $this->validData())
            ->assertRedirect(route('admin.service-places.index'));
        $place = ServicePlace::query()->sole();
        $this->assertSame(ServicePlaceType::Mechanic, $place->type);
        $this->assertSame(30.0444196, $place->latitude);
        $this->assertSame(31.2357116, $place->longitude);
        $this->assertTrue($place->is_active);

        $this->get(route('admin.service-places.edit', $place))->assertOk()->assertSee('30.0444196')->assertSee('Tahrir St');
        $this->put(route('admin.service-places.update', $place), $this->validData(['type' => 'tire_shop', 'is_active' => '0']))
            ->assertRedirect(route('admin.service-places.index'));
        $this->assertSame(ServicePlaceType::TireShop, $place->refresh()->type);
        $this->assertFalse($place->is_active);

        $this->delete(route('admin.service-places.destroy', $place))->assertSessionHasNoErrors();
        $this->assertModelMissing($place);
    }

    public function test_admin_can_filter_and_search_places(): void
    {
        ServicePlace::factory()->create(['type' => ServicePlaceType::Mechanic, 'name_en' => 'Fixer', 'address' => 'Nasr City']);
        ServicePlace::factory()->inactive()->create(['type' => ServicePlaceType::GasStation, 'name_en' => 'Fuelly', 'address' => 'Maadi']);
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.service-places.index'))->assertOk()->assertSee('Fixer')->assertSee('Fuelly');

        foreach ([['type' => 'mechanic'], ['status' => 'active'], ['search' => 'Nasr']] as $filter) {
            $this->get(route('admin.service-places.index', $filter))->assertOk()->assertSee('Fixer')->assertDontSee('Fuelly');
        }
    }

    public function test_admin_can_toggle_a_place(): void
    {
        $place = ServicePlace::factory()->create();

        $this->actingAs($this->admin, 'admin')->patch(route('admin.service-places.toggle-status', $place))->assertRedirect();

        $this->assertFalse($place->refresh()->is_active);
    }

    /**
     * @param  array<string, mixed>  $invalid
     */
    #[DataProvider('invalidPlaces')]
    public function test_invalid_places_are_rejected(array $invalid): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.service-places.store'), $this->validData($invalid))
            ->assertSessionHasErrors(array_key_first($invalid));

        $this->assertDatabaseCount('service_places', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidPlaces(): array
    {
        return [
            'unknown type' => [['type' => 'hotel']],
            'no Arabic name' => [['name_ar' => '']],
            'no English name' => [['name_en' => '']],
            'no address' => [['address' => '']],
            'latitude out of range' => [['latitude' => '91']],
            'longitude out of range' => [['longitude' => '181']],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'type' => 'mechanic',
            'name_ar' => 'ورشة النيل',
            'name_en' => 'Nile Garage',
            'address' => 'Tahrir St',
            'latitude' => '30.0444196',
            'longitude' => '31.2357116',
            'is_active' => '1',
            ...$overrides,
        ];
    }
}
