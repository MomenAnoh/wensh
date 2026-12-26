<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\OtpChallenge;
use App\Notifications\AdminPasswordResetCode;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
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

    public function test_admin_can_reset_a_forgotten_password_with_the_development_code(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('admin.password.request'));
        $this->get(route('admin.password.request'))->assertOk();
        $this->requestCode()->assertRedirect(route('admin.password.reset'));
        $this->get(route('admin.password.reset'))->assertOk()->assertSee($this->admin->email);

        $this->submitCode('1234')->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password', $this->admin->refresh()->password));
        $this->assertDatabaseHas('activity_logs', ['event' => 'password_reset', 'causer_id' => $this->admin->id]);
    }

    public function test_a_code_works_only_once(): void
    {
        $this->requestCode();
        $this->submitCode('1234')->assertRedirect(route('login'));

        $this->withSession(['admin_password_reset_email' => $this->admin->email]);
        $this->submitCode('1234')->assertSessionHasErrors('code');
    }

    public function test_the_code_is_locked_after_too_many_wrong_attempts(): void
    {
        $this->requestCode();

        for ($attempt = 0; $attempt < config('auth_otp.max_attempts'); $attempt++) {
            $this->submitCode('9999')->assertSessionHasErrors('code');
        }

        $this->submitCode('1234')->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('password', $this->admin->refresh()->password));
    }

    public function test_an_expired_code_is_rejected(): void
    {
        $this->requestCode();
        $this->travel(config('auth_otp.expires_in') + 1)->seconds();

        $this->submitCode('1234')->assertSessionHasErrors('code');
    }

    public function test_an_unknown_email_gets_the_same_response_and_no_code(): void
    {
        $this->requestCode('nobody@example.com')->assertRedirect(route('admin.password.reset'))->assertSessionHasNoErrors();

        $this->assertSame(0, OtpChallenge::query()->count());
    }

    public function test_codes_cannot_be_requested_back_to_back(): void
    {
        $this->requestCode();

        $this->requestCode()->assertSessionHasErrors('email');
    }

    public function test_the_fixed_code_does_not_work_outside_development(): void
    {
        Notification::fake();
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->requestCode()->assertRedirect(route('admin.password.reset'));

        Notification::assertSentTo($this->admin, AdminPasswordResetCode::class);
        $this->submitCode('1234')->assertSessionHasErrors('code');
    }

    private function requestCode(?string $email = null): TestResponse
    {
        return $this->post(route('admin.password.email'), ['email' => $email ?? $this->admin->email]);
    }

    private function submitCode(string $code): TestResponse
    {
        return $this->post(route('admin.password.update'), [
            'code' => $code, 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ]);
    }
}
