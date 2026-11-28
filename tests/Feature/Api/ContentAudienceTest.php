<?php

namespace Tests\Feature\Api;

use App\Enums\AudienceType;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentAudienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_faq_endpoints_only_return_content_for_their_audience(): void
    {
        Faq::query()->create([
            'audience' => AudienceType::User,
            'question' => ['en' => 'User question'],
            'answer' => ['en' => 'User answer'],
            'sort_order' => 1,
        ]);
        Faq::query()->create([
            'audience' => AudienceType::Wensh,
            'question' => ['en' => 'Wensh question'],
            'answer' => ['en' => 'Wensh answer'],
            'sort_order' => 1,
        ]);

        $this->getJson('/api/v1/user/content/faqs')
            ->assertOk()
            ->assertJsonFragment(['question' => 'User question'])
            ->assertJsonMissing(['question' => 'Wensh question']);

        $this->getJson('/api/v1/driver/content/faqs')
            ->assertOk()
            ->assertJsonFragment(['question' => 'Wensh question'])
            ->assertJsonMissing(['question' => 'User question']);
    }

    public function test_wensh_information_pages_are_available_without_authentication(): void
    {
        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/driver/content/privacy-policy')
            ->assertOk()
            ->assertJsonPath('data.title', 'Privacy Policy');
    }
}
