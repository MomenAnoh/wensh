<?php

namespace Tests\Feature\Api\Driver;

use App\Models\Country;
use App\Models\OtpChallenge;
use App\Models\Wensh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Country::factory()->egypt()->create();
    }

    public function test_new_wensh_can_register_without_resubmitting_the_verified_phone(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $phoneCode = '+20';
        $phone = '1000000123';
        $this->postJson('/api/v1/driver/auth/otp/send', [
            'phone_code' => $phoneCode,
            'phone' => $phone,
        ])->assertOk();

        $verificationResponse = $this->postJson('/api/v1/driver/auth/otp/verify', [
            'phone_code' => $phoneCode,
            'phone' => $phone,
            'code' => '123456',
        ]);
        $verificationResponse->assertOk()
            ->assertJsonPath('data.phone_verified', true)
            ->assertJsonPath('data.registration_required', true);
        $registrationToken = $verificationResponse->json('data.registration_token');
        $this->assertIsString($registrationToken);
        $this->assertNotSame('', $registrationToken);

        $response = $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/driver/auth/register', $this->registrationData($registrationToken));

        $response->assertCreated()
            ->assertJsonPath('data.wensh.phone_code', $phoneCode)
            ->assertJsonPath('data.wensh.phone', $phone);
        $this->assertDatabaseHas('wenshes', [
            'phone_code' => $phoneCode,
            'phone' => $phone,
        ]);
        $this->assertNotNull(OtpChallenge::query()->where('phone', 'driver:'.$phoneCode.':'.$phone)->firstOrFail()->consumed_at);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/driver/auth/register', $this->registrationData($registrationToken))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('registration_token');

        $this->assertSame(1, Wensh::query()->where('phone_code', $phoneCode)->where('phone', $phone)->count());
    }

    public function test_registration_rejects_an_invalid_registration_token(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/driver/auth/register', $this->registrationData('invalid-token'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('registration_token');

        $this->assertDatabaseCount('wenshes', 0);
    }

    public function test_registration_token_expires_with_the_otp_challenge(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $phoneCode = '+20';
        $phone = '1000000124';
        $this->postJson('/api/v1/driver/auth/otp/send', [
            'phone_code' => $phoneCode,
            'phone' => $phone,
        ])->assertOk();
        $verificationResponse = $this->postJson('/api/v1/driver/auth/otp/verify', [
            'phone_code' => $phoneCode,
            'phone' => $phone,
            'code' => '123456',
        ])->assertOk();
        $registrationToken = $verificationResponse->json('data.registration_token');

        $this->travel(6)->minutes();

        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/driver/auth/register', $this->registrationData($registrationToken))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('registration_token');

        $this->assertDatabaseCount('wenshes', 0);
    }

    /**
     * @return array<string, UploadedFile|string>
     */
    private function registrationData(string $registrationToken): array
    {
        return [
            'registration_token' => $registrationToken,
            'full_name' => 'Test Wensh',
            'email' => 'wensh@example.com',
            'photo' => UploadedFile::fake()->image('photo.jpg'),
            'license_image' => UploadedFile::fake()->image('license.jpg'),
            'truck_plate_number' => 'ABC-123',
            'truck_image' => UploadedFile::fake()->image('truck.jpg'),
            'coverage_radius_km' => '100',
        ];
    }
}
