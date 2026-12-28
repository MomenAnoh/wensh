<?php

namespace Tests\Feature;

use App\Enums\ServicePlaceType;
use App\Models\ServicePlace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePlaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_type_is_stored_with_its_names_and_location(): void
    {
        foreach (ServicePlaceType::cases() as $type) {
            $place = ServicePlace::query()->create([
                'type' => $type,
                'name_ar' => 'اسم المكان',
                'name_en' => 'Place name',
                'address' => 'شارع التحرير، القاهرة',
                'latitude' => 30.0444196,
                'longitude' => 31.2357116,
            ])->refresh();

            $this->assertSame($type, $place->type);
            $this->assertSame('اسم المكان', $place->name_ar);
            $this->assertSame('Place name', $place->name_en);
            $this->assertSame('شارع التحرير، القاهرة', $place->address);
            $this->assertSame(30.0444196, $place->latitude);
            $this->assertSame(31.2357116, $place->longitude);
            $this->assertTrue($place->is_active);
        }
    }

    public function test_places_can_be_filtered_by_type_and_active_state(): void
    {
        $mechanic = ServicePlace::factory()->create(['type' => ServicePlaceType::Mechanic]);
        ServicePlace::factory()->inactive()->create(['type' => ServicePlaceType::Mechanic]);
        ServicePlace::factory()->create(['type' => ServicePlaceType::TireShop]);

        $places = ServicePlace::query()->active()->ofType(ServicePlaceType::Mechanic)->pluck('id');

        $this->assertSame([$mechanic->id], $places->all());
    }

    public function test_changes_are_recorded_in_the_activity_log(): void
    {
        ServicePlace::factory()->create();

        $this->assertDatabaseHas('activity_logs', ['category' => 'service_places', 'event' => 'created']);
        $this->assertNotSame('admin.activity.categories.service_places', __('admin.activity.categories.service_places'));
    }
}
