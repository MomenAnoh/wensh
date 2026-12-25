<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CountryManagementTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $this->withSession(['admin_locale' => 'en']);
    }

    public function test_country_management_requires_admin_authentication(): void
    {
        $this->get(route('admin.countries.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_countries_in_a_paginated_table(): void
    {
        Country::factory()->egypt()->create(['name_en' => 'AAA Egypt']);
        Country::factory()->count(11)->create();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.index'))
            ->assertOk()
            ->assertViewHas('countries', fn ($countries): bool => $countries->count() === 10 && $countries->total() === 12)
            ->assertSee('AAA Egypt')
            ->assertSee('+20')
            ->assertSee(route('admin.countries.toggle-status', Country::query()->where('phone_code', '+20')->first()));

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('countries', fn ($countries): bool => $countries->count() === 2);
    }

    public function test_pagination_is_shown_even_when_all_countries_fit_on_one_page(): void
    {
        Country::factory()->count(3)->create();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.index'))
            ->assertOk()
            ->assertSee('Showing 1 - 3 of 3')
            ->assertSee('aria-current="page"', false);
    }

    public function test_admin_can_filter_countries_by_status_and_search(): void
    {
        Country::factory()->egypt()->create();
        Country::factory()->inactive()->create(['name_en' => 'Hidden Land', 'phone_code' => '+999']);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Hidden Land')
            ->assertDontSee('Egypt');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.index', ['search' => '+20']))
            ->assertOk()
            ->assertSee('Egypt')
            ->assertDontSee('Hidden Land');
    }

    public function test_admin_can_open_the_create_and_edit_pages(): void
    {
        $country = Country::factory()->egypt()->create();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.create'))
            ->assertOk()
            ->assertSee(route('admin.countries.store'));

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.countries.edit', $country))
            ->assertOk()
            ->assertSee(route('admin.countries.update', $country))
            ->assertSee('Egypt');
    }

    public function test_admin_can_activate_and_deactivate_a_country(): void
    {
        $country = Country::factory()->egypt()->create();
        $indexUrl = route('admin.countries.index', ['page' => 1]);

        $this->actingAs($this->admin, 'admin')
            ->from($indexUrl)
            ->patch(route('admin.countries.toggle-status', $country))
            ->assertRedirect($indexUrl)
            ->assertSessionHas('status', 'Egypt has been deactivated.');
        $this->assertFalse($country->refresh()->is_active);

        $this->actingAs($this->admin, 'admin')
            ->from($indexUrl)
            ->patch(route('admin.countries.toggle-status', $country))
            ->assertRedirect($indexUrl);
        $this->assertTrue($country->refresh()->is_active);
    }

    public function test_admin_can_create_a_country_with_a_logo(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.countries.store'), [
                'name_ar' => 'مصر',
                'name_en' => 'Egypt',
                'phone_code' => '+20',
                'logo' => UploadedFile::fake()->image('egypt.png'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.countries.index'));

        $country = Country::query()->where('phone_code', '+20')->firstOrFail();
        $this->assertSame('Egypt', $country->name_en);
        $this->assertTrue($country->is_active);
        Storage::disk('public')->assertExists($country->logo);
    }

    public function test_country_phone_code_must_be_unique_and_well_formed(): void
    {
        Country::factory()->egypt()->create();

        foreach (['+20', '20', '+12345'] as $phoneCode) {
            $this->actingAs($this->admin, 'admin')
                ->post(route('admin.countries.store'), [
                    'name_ar' => 'دولة',
                    'name_en' => 'Country',
                    'phone_code' => $phoneCode,
                    'logo' => UploadedFile::fake()->image('flag.png'),
                ])
                ->assertSessionHasErrors('phone_code');
        }

        $this->assertDatabaseCount('countries', 1);
    }

    public function test_admin_can_update_a_country_and_replace_its_logo(): void
    {
        $oldLogo = UploadedFile::fake()->image('old.png')->store('countries', 'public');
        $country = Country::factory()->egypt()->create(['logo' => $oldLogo]);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.countries.update', $country), [
                'name_ar' => 'جمهورية مصر',
                'name_en' => 'Egypt',
                'phone_code' => '+20',
                'logo' => UploadedFile::fake()->image('new.png'),
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.countries.index'));

        $country->refresh();
        $this->assertSame('جمهورية مصر', $country->name_ar);
        $this->assertFalse($country->is_active);
        $this->assertNotSame($oldLogo, $country->logo);
        Storage::disk('public')->assertExists($country->logo);
        Storage::disk('public')->assertMissing($oldLogo);
    }

    public function test_a_country_used_by_accounts_cannot_be_deleted_or_have_its_code_changed(): void
    {
        $country = Country::factory()->egypt()->create();
        User::factory()->create(['phone_code' => '+20', 'phone' => '1000000001']);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.countries.destroy', $country))
            ->assertSessionHasErrors('country');

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.countries.update', $country), [
                'name_ar' => 'مصر',
                'name_en' => 'Egypt',
                'phone_code' => '+21',
            ])
            ->assertSessionHasErrors('phone_code');

        $this->assertDatabaseHas('countries', ['id' => $country->id, 'phone_code' => '+20']);
    }

    public function test_admin_can_delete_an_unused_country(): void
    {
        $logo = UploadedFile::fake()->image('flag.png')->store('countries', 'public');
        $country = Country::factory()->create(['logo' => $logo]);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.countries.index'))
            ->delete(route('admin.countries.destroy', $country))
            ->assertRedirect(route('admin.countries.index'));

        $this->assertModelMissing($country);
        Storage::disk('public')->assertMissing($logo);
    }
}
