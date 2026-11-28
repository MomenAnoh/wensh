<?php

namespace Tests\Feature\Api\Driver;

use App\Enums\AudienceType;
use App\Models\ComplaintType;
use App\Models\Wensh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    public function test_complaint_types_only_include_active_wensh_types(): void
    {
        $wenshType = $this->createType(AudienceType::Wensh);
        $this->createType(AudienceType::User);
        $this->createType(AudienceType::Wensh, false);

        $this->getJson('/api/v1/driver/complaint-types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $wenshType->id);
    }

    public function test_authenticated_wensh_can_submit_complaint_without_image(): void
    {
        $wensh = Wensh::query()->create([
            'full_name' => 'Test Wensh',
            'phone_code' => '+20',
            'phone' => '1000000201',
        ]);
        $type = $this->createType(AudienceType::Wensh);

        $this->actingAs($wensh, 'wensh')
            ->postJson('/api/v1/driver/complaints', [
                'complaint_type_id' => $type->id,
                'description' => 'I cannot see new requests.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.complaint_type.id', $type->id)
            ->assertJsonPath('data.image', null);

        $this->assertDatabaseHas('complaints', [
            'complaint_type_id' => $type->id,
            'user_id' => null,
            'wensh_id' => $wensh->id,
            'description' => 'I cannot see new requests.',
            'image' => null,
        ]);
    }

    public function test_returns_401_when_wensh_submits_complaint_without_authentication(): void
    {
        $userType = $this->createType(AudienceType::User);

        $this->postJson('/api/v1/driver/complaints', [
            'complaint_type_id' => $userType->id,
            'description' => 'A complaint.',
        ])->assertUnauthorized();
    }

    public function test_returns_422_when_wensh_uses_user_complaint_type(): void
    {
        $userType = $this->createType(AudienceType::User);

        $wensh = Wensh::query()->create([
            'phone_code' => '+20',
            'phone' => '1000000202',
        ]);

        $this->actingAs($wensh, 'wensh')
            ->postJson('/api/v1/driver/complaints', [
                'complaint_type_id' => $userType->id,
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
