<?php

namespace Tests\Feature\Api\User;

use App\Enums\AudienceType;
use App\Models\Complaint;
use App\Models\ComplaintType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    public function test_complaint_types_only_include_active_user_types(): void
    {
        $userType = $this->createType(AudienceType::User);
        $this->createType(AudienceType::Wensh);
        $this->createType(AudienceType::User, false);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson('/api/v1/user/complaint-types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $userType->id)
            ->assertJsonPath('data.0.name', $userType->name['ar']);
    }

    public function test_authenticated_user_can_submit_complaint_without_image(): void
    {
        $user = User::factory()->create(['phone' => '+201000000201']);
        $type = $this->createType(AudienceType::User);

        $this->actingAs($user, 'api')
            ->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/user/complaints', [
                'complaint_type_id' => $type->id,
                'description' => 'The service did not arrive.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.complaint_type.id', $type->id)
            ->assertJsonPath('data.complaint_type.name', $type->name['ar'])
            ->assertJsonPath('data.image', null);

        $this->assertDatabaseHas('complaints', [
            'complaint_type_id' => $type->id,
            'user_id' => $user->id,
            'wensh_id' => null,
            'description' => 'The service did not arrive.',
            'image' => null,
        ]);
    }

    public function test_authenticated_user_complaint_image_is_stored_and_returned(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['phone' => '+201000000203']);
        $type = $this->createType(AudienceType::User);

        $response = $this->actingAs($user, 'api')
            ->post('/api/v1/user/complaints', [
                'complaint_type_id' => $type->id,
                'description' => 'The vehicle was damaged.',
                'image' => UploadedFile::fake()->image('damage.png'),
            ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $complaint = Complaint::query()->where('description', 'The vehicle was damaged.')->firstOrFail();

        Storage::disk('public')->assertExists($complaint->image);
        $response->assertJsonPath('data.image', Storage::disk('public')->url($complaint->image));
    }

    public function test_returns_401_when_user_submits_complaint_without_authentication(): void
    {
        $wenshType = $this->createType(AudienceType::Wensh);

        $this->postJson('/api/v1/user/complaints', [
            'complaint_type_id' => $wenshType->id,
            'description' => 'A complaint.',
        ])->assertUnauthorized();
    }

    public function test_returns_422_when_user_uses_wensh_complaint_type(): void
    {
        $wenshType = $this->createType(AudienceType::Wensh);

        $user = User::factory()->create(['phone' => '+201000000202']);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/user/complaints', [
                'complaint_type_id' => $wenshType->id,
                'description' => 'A complaint.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('complaint_type_id');
    }

    private function createType(AudienceType $audience, bool $isActive = true): ComplaintType
    {
        static $counter = 0;
        $counter++;

        return ComplaintType::query()->create([
            'audience' => $audience,
            'name' => ['en' => 'Type '.$counter, 'ar' => 'نوع '.$counter],
            'description' => ['en' => 'Description', 'ar' => 'الوصف'],
            'sort_order' => $counter,
            'is_active' => $isActive,
        ]);
    }
}
