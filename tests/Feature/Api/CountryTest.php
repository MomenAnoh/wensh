<?php

namespace Tests\Feature\Api;

use App\Models\Country;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_and_driver_apps_list_only_active_countries_in_the_requested_language(): void
    {
        Country::factory()->egypt()->create(['logo' => 'countries/egypt.png']);
        Country::factory()->inactive()->create(['phone_code' => '+966']);

        foreach (['/api/v1/user/countries', '/api/v1/driver/countries'] as $url) {
            $this->withHeader('Accept-Language', 'ar')
                ->getJson($url)
                ->assertOk()
                ->assertJsonPath('message', 'تم تحميل الدول بنجاح.')
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.name', 'مصر')
                ->assertJsonPath('data.0.phone_code', '+20')
                ->assertJsonPath('data.0.logo', fn (string $logo): bool => str_ends_with($logo, '/storage/countries/egypt.png'));
        }

        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/user/countries')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Egypt');
    }

    public function test_country_seeder_stores_a_flag_for_each_country_without_overwriting_uploaded_logos(): void
    {
        Storage::fake('public');
        Country::factory()->egypt()->create(['logo' => 'countries/uploaded.png']);

        $this->seed(CountrySeeder::class);

        $this->assertSame(8, Country::query()->count());
        $this->assertSame('countries/uploaded.png', Country::query()->where('phone_code', '+20')->value('logo'));
        $this->assertSame('countries/sa.png', Country::query()->where('phone_code', '+966')->value('logo'));
        Country::query()->where('phone_code', '!=', '+20')->each(
            fn (Country $country) => Storage::disk('public')->assertExists($country->logo),
        );
    }
}
