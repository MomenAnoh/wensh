<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_requires_admin_authentication(): void
    {
        $this->get(route('admin.settings.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_settings_page_when_no_settings_exist(): void
    {
        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(route('admin.settings.update'))
            ->assertSee('name="logo"', false)
            ->assertSee('name="splash_screen"', false);
    }

    public function test_admin_can_create_settings_with_logo_and_splash_screen(): void
    {
        Storage::fake('public');

        $this->actingAs($this->createAdmin(), 'admin')
            ->put(route('admin.settings.update'), [
                ...$this->validPayload(),
                'logo' => UploadedFile::fake()->image('logo.png', 512, 512),
                'splash_screen' => UploadedFile::fake()->image('splash.png', 1242, 2688),
                'force_update' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('status');

        $setting = Setting::query()->sole();

        $this->assertSame('Wensh', $setting->app_name_en);
        $this->assertSame('10.00', $setting->app_fee);
        $this->assertTrue($setting->force_update);
        $this->assertFalse($setting->maintenance_mode);
        Storage::disk('public')->assertExists([$setting->logo, $setting->splash_screen]);
    }

    public function test_uploading_new_logo_replaces_old_file_and_keeps_splash_screen(): void
    {
        Storage::fake('public');
        $oldLogo = UploadedFile::fake()->image('old.png')->store('settings', 'public');
        $splashScreen = UploadedFile::fake()->image('splash.png')->store('settings', 'public');
        Setting::query()->create([
            ...$this->validPayload(),
            'logo' => $oldLogo,
            'splash_screen' => $splashScreen,
        ]);

        $this->actingAs($this->createAdmin(), 'admin')
            ->put(route('admin.settings.update'), [
                ...$this->validPayload(),
                'logo' => UploadedFile::fake()->image('new.png'),
            ])
            ->assertRedirect(route('admin.settings.index'));

        $setting = Setting::query()->sole();

        Storage::disk('public')->assertMissing($oldLogo);
        Storage::disk('public')->assertExists($setting->logo);
        $this->assertSame($splashScreen, $setting->splash_screen);
    }

    public function test_admin_can_remove_splash_screen(): void
    {
        Storage::fake('public');
        $splashScreen = UploadedFile::fake()->image('splash.png')->store('settings', 'public');
        Setting::query()->create([...$this->validPayload(), 'splash_screen' => $splashScreen]);

        $this->actingAs($this->createAdmin(), 'admin')
            ->put(route('admin.settings.update'), [...$this->validPayload(), 'remove_splash_screen' => '1'])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertNull(Setting::query()->sole()->splash_screen);
        Storage::disk('public')->assertMissing($splashScreen);
    }

    public function test_settings_update_rejects_invalid_values(): void
    {
        $this->actingAs($this->createAdmin(), 'admin')
            ->put(route('admin.settings.update'), [
                ...$this->validPayload(),
                'app_fee' => 150,
                'primary_color' => 'blue',
                'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['app_fee', 'primary_color', 'logo']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_mobile_apps_can_fetch_settings(): void
    {
        Storage::fake('public');
        Setting::query()->create([
            ...$this->validPayload(),
            'logo' => 'settings/logo.png',
            'maintenance_mode' => true,
        ]);

        foreach (['api.v1.user.settings.show', 'api.v1.driver.settings.show'] as $routeName) {
            $this->getJson(route($routeName), ['Accept-Language' => 'ar'])
                ->assertOk()
                ->assertJsonPath('data.app_name', 'ونش')
                ->assertJsonPath('data.logo', Storage::disk('public')->url('settings/logo.png'))
                ->assertJsonPath('data.splash_screen', null)
                ->assertJsonPath('data.pricing.app_fee', 10)
                ->assertJsonPath('data.maintenance_mode', true);
        }
    }

    private function createAdmin(): Admin
    {
        return Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
    }

    /**
     * @return array<string, string|int|float>
     */
    private function validPayload(): array
    {
        return [
            'app_name_ar' => 'ونش',
            'app_name_en' => 'Wensh',
            'primary_color' => '#2563EB',
            'app_fee' => 10,
            'km_price' => 5.5,
            'cancel_fee' => 20,
            'min_allowed_time_for_cancel' => 5,
            'support_phone' => '+201000000000',
            'support_email' => 'support@example.com',
            'min_android_version' => '1.0.0',
        ];
    }
}
