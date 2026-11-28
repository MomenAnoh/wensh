<?php

namespace Tests\Feature\Admin;

use App\Enums\AudienceType;
use App\Models\Admin;
use App\Models\ComplaintType;
use App\Models\ContentPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_management_requires_admin_authentication(): void
    {
        $this->get('/admin/content')->assertRedirect(route('login'));
    }

    public function test_admin_can_create_faq_for_selected_audience(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.content.faqs.store'), [
                'audience' => AudienceType::Wensh->value,
                'question' => ['en' => 'How do offers work?', 'ar' => 'كيف تعمل العروض؟'],
                'answer' => ['en' => 'Send an offer from a request.', 'ar' => 'أرسل عرضًا من الطلب.'],
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.content.index', ['audience' => 'wensh']));

        $this->assertDatabaseHas('faqs', [
            'audience' => AudienceType::Wensh->value,
            'question->en' => 'How do offers work?',
        ]);
    }

    public function test_admin_can_switch_between_audience_tabs(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.content.index', ['audience' => 'wensh']))
            ->assertOk()
            ->assertSee('Wensh')
            ->assertSee('Complaint types');
    }

    public function test_admin_can_update_localized_page_for_selected_audience(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.content.page.update'), [
                'audience' => AudienceType::Wensh->value,
                'slug' => 'about-us',
                'content' => [
                    'en' => [
                        'title' => 'About Wensh Providers',
                        'last_updated' => '2026-10-01',
                        'sections_json' => '[{"title":"Our goal","body":"Connect providers and customers."}]',
                    ],
                    'ar' => [
                        'title' => 'من نحن',
                        'last_updated' => '2026-10-01',
                        'sections_json' => '[{"title":"هدفنا","body":"ربط مقدمي الخدمة بالعملاء."}]',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.content.index', ['audience' => 'wensh']));

        $page = ContentPage::query()
            ->where('audience', AudienceType::Wensh)
            ->where('slug', 'about-us')
            ->firstOrFail();

        $this->assertSame('About Wensh Providers', $page->content['en']['title']);
        $this->assertSame('Our goal', $page->content['en']['sections'][0]['title']);
    }

    public function test_admin_can_create_complaint_type_for_selected_audience(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.content.complaint-types.store'), [
                'audience' => AudienceType::Wensh->value,
                'name' => ['en' => 'Account issue', 'ar' => 'مشكلة في الحساب'],
                'description' => ['en' => 'Account help', 'ar' => 'مساعدة الحساب'],
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.content.index', ['audience' => 'wensh']));

        $this->assertSame(
            'Account issue',
            ComplaintType::query()->where('audience', AudienceType::Wensh)->firstOrFail()->name['en'],
        );
    }
}
