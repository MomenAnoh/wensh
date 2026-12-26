<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileTest extends TestCase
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

    public function test_admin_can_change_their_name_without_a_password(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => $this->admin->email])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertSame('New Name', $this->admin->refresh()->name);
        $this->get(route('admin.profile.edit'))->assertOk()->assertSee('New Name');
    }

    public function test_changing_the_email_requires_the_current_password(): void
    {
        $this->actingAs($this->admin, 'admin');

        foreach ([null, 'wrong'] as $password) {
            $this->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => 'new@example.com', 'email_password' => $password])
                ->assertSessionHasErrors('email_password');
        }

        $this->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => 'new@example.com', 'email_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $this->admin->refresh()->email);
    }

    public function test_admin_can_change_their_password_and_stays_signed_in(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->put(route('admin.profile.password.update'), ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('admin.profile.password.update'), ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password', $this->admin->refresh()->password));
        $this->get(route('admin.profile.edit'))->assertOk();
        $this->assertDatabaseHas('activity_logs', ['event' => 'password_changed', 'causer_id' => $this->admin->id]);
    }

    public function test_a_session_opened_before_a_password_change_is_signed_out(): void
    {
        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'password']);
        $this->get(route('admin.profile.edit'))->assertOk();

        $this->admin->refresh()->update(['password' => 'changed-elsewhere']);
        auth('admin')->forgetUser();

        $this->get(route('admin.profile.edit'))->assertRedirect(route('login'));
    }
}
