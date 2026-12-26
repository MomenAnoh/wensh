<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityCategory;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\CarType;
use App\Models\Country;
use App\Models\Wensh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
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

    public function test_activity_log_requires_admin_authentication(): void
    {
        $this->get(route('admin.activity.index'))->assertRedirect(route('login'));
    }

    public function test_changes_made_by_an_admin_are_recorded_with_old_and_new_values(): void
    {
        $carType = CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus']);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.car-types.update', $carType), ['name_ar' => 'باص', 'name_en' => 'Coach', 'is_active' => '1']);

        $log = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame(ActivityCategory::CarTypes, $log->category);
        $this->assertSame('updated', $log->event);
        $this->assertSame('admin', $log->causerKind());
        $this->assertSame('Admin', $log->causer_name);
        $this->assertSame($carType->id, $log->subject_id);
        $this->assertSame([['field' => 'name_en', 'old' => 'Bus', 'new' => 'Coach']], $log->changedFields());
    }

    public function test_driver_approval_is_recorded_as_its_own_event(): void
    {
        $wensh = Wensh::query()->create(['full_name' => 'Driver', 'phone_code' => '+20', 'phone' => '1000000001']);

        $this->actingAs($this->admin, 'admin')->patch(route('admin.drivers.approve', $wensh));

        $this->assertDatabaseHas('activity_logs', [
            'category' => 'drivers', 'event' => 'approved', 'causer_id' => $this->admin->id, 'subject_id' => $wensh->id,
        ]);
    }

    public function test_admin_sign_in_attempts_are_recorded_without_the_password(): void
    {
        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'wrong-secret']);
        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'password']);

        $this->assertDatabaseHas('activity_logs', ['event' => 'login_failed', 'causer_id' => null, 'subject_label' => $this->admin->email]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'login', 'causer_id' => $this->admin->id]);
        $this->assertStringNotContainsString('wrong-secret', ActivityLog::query()->get()->toJson());
        $this->assertStringNotContainsString($this->admin->password, ActivityLog::query()->get()->toJson());
    }

    public function test_customer_sign_up_is_recorded_as_done_by_the_customer(): void
    {
        Country::factory()->egypt()->create();
        $phone = ['phone_code' => '+20', 'phone' => '1000000009'];
        $this->postJson(route('api.v1.user.auth.otp.send'), $phone)->assertOk();
        $this->postJson(route('api.v1.user.auth.otp.verify'), [...$phone, 'code' => config('auth_otp.fixed_code')])->assertOk();

        foreach (['otp_sent', 'login'] as $event) {
            $this->assertDatabaseHas('activity_logs', ['category' => 'authentication', 'event' => $event]);
        }
        $created = ActivityLog::query()->where(['category' => 'users', 'event' => 'created'])->firstOrFail();
        $this->assertSame('user', $created->causerKind());
    }

    public function test_log_page_filters_by_category_and_person(): void
    {
        CarType::query()->create(['name_ar' => 'باص', 'name_en' => 'Bus Type']);
        Wensh::query()->create(['full_name' => 'Driver Name', 'phone_code' => '+20', 'phone' => '1000000001']);

        $this->actingAs($this->admin, 'admin');
        $this->get(route('admin.activity.index', ['category' => 'car_types']))
            ->assertOk()->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1);
        $this->get(route('admin.activity.index', ['causer' => 'driver']))
            ->assertOk()->assertSee('Driver Name')->assertDontSee('Bus Type');
        $this->get(route('admin.activity.index', ['causer' => 'nobody']))->assertSessionHasErrors('causer');
    }
}
