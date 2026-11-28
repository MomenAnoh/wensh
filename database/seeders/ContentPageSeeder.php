<?php

namespace Database\Seeders;

use App\Enums\AudienceType;
use App\Models\ContentPage;
use Illuminate\Database\Seeder;

class ContentPageSeeder extends Seeder
{
    private const SLUGS = ['terms-and-conditions', 'privacy-policy', 'about-us'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::SLUGS as $slug) {
            $userContent = [
                'ar' => __('content.pages.'.$slug, [], 'ar'),
                'en' => __('content.pages.'.$slug, [], 'en'),
            ];

            ContentPage::query()->firstOrCreate(
                ['audience' => AudienceType::User, 'slug' => $slug],
                ['content' => $userContent],
            );

            ContentPage::query()->firstOrCreate(
                ['audience' => AudienceType::Wensh, 'slug' => $slug],
                ['content' => $this->wenshContent($slug)],
            );
        }
    }

    /**
     * @return array{ar: array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}, en: array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}}
     */
    private function wenshContent(string $slug): array
    {
        $pages = [
            'terms-and-conditions' => [
                'ar' => ['title' => 'الشروط والأحكام', 'last_updated' => '2026-10-01', 'sections' => [
                    ['title' => 'استخدام التطبيق', 'body' => 'يتيح التطبيق لمقدمي خدمات الونش استقبال طلبات العملاء وإرسال عروض الأسعار. يجب تقديم معلومات صحيحة والالتزام بتفاصيل الطلب المقبول.'],
                    ['title' => 'العروض والخدمات', 'body' => 'راجع تفاصيل الموقع والمركبة قبل إرسال عرضك، ولا تبدأ تنفيذ الخدمة إلا بعد قبول العرض والتنسيق مع العميل.'],
                    ['title' => 'الحساب والمراجعة', 'body' => 'يخضع تفعيل الحساب لمراجعة بيانات ومستندات التسجيل. حافظ على تحديث بياناتك والتزم بمتطلبات السلامة والأنظمة المحلية.'],
                ]],
                'en' => ['title' => 'Terms and Conditions', 'last_updated' => '2026-10-01', 'sections' => [
                    ['title' => 'Using the app', 'body' => 'The app lets towing providers receive customer requests and submit price offers. Provide accurate information and honor the details of an accepted request.'],
                    ['title' => 'Offers and services', 'body' => 'Review the location and vehicle details before sending an offer. Start the service only after the offer is accepted and arrangements are made with the customer.'],
                    ['title' => 'Account and review', 'body' => 'Account activation is subject to review of your registration details and documents. Keep your details current and follow safety requirements and local laws.'],
                ]],
            ],
            'privacy-policy' => [
                'ar' => ['title' => 'سياسة الخصوصية', 'last_updated' => '2026-10-01', 'sections' => [
                    ['title' => 'المعلومات التي نجمعها', 'body' => 'نجمع بيانات التسجيل والتواصل والموقع عند استخدام الميزات التي تحتاج إليه، بالإضافة إلى تفاصيل العروض والطلبات التي تتعامل معها.'],
                    ['title' => 'استخدام المعلومات', 'body' => 'نستخدم البيانات لتشغيل الخدمة ومطابقة الطلبات والتواصل بشأنها ومراجعة الحسابات وتحسين التطبيق.'],
                    ['title' => 'حماية بياناتك', 'body' => 'نقصر استخدام البيانات على الأغراض اللازمة لتقديم الخدمة، ويمكنك التواصل مع الدعم لطلب المساعدة بشأن حسابك.'],
                ]],
                'en' => ['title' => 'Privacy Policy', 'last_updated' => '2026-10-01', 'sections' => [
                    ['title' => 'Information we collect', 'body' => 'We collect registration and contact details, location when you use features that need it, and details of the offers and requests you handle.'],
                    ['title' => 'How we use information', 'body' => 'We use your information to operate the service, match and communicate about requests, review accounts, and improve the app.'],
                    ['title' => 'Protecting your data', 'body' => 'We limit data use to what is needed to provide the service. Contact support for help with your account information.'],
                ]],
            ],
            'about-us' => [
                'ar' => ['title' => 'من نحن', 'last_updated' => '2026-10-01', 'sections' => [
                    ['title' => 'ونش لمقدمي الخدمة', 'body' => 'ونش منصة تساعد مقدمي خدمات النقل والإنقاذ على الوصول إلى طلبات العملاء وإدارة عروضهم من مكان واحد.'],
                    ['title' => 'هدفنا', 'body' => 'نسعى إلى تسهيل التواصل بين العملاء ومقدمي الخدمة وتوفير تجربة واضحة لمتابعة الطلبات وتنفيذها.'],
                ]],
                'en' => ['title' => 'About Us', 'last_updated' => '2026-10-01', 'sections' => [
                    ['title' => 'Wensh for service providers', 'body' => 'Wensh helps towing and roadside providers discover customer requests and manage their offers in one place.'],
                    ['title' => 'Our goal', 'body' => 'We aim to make it easier for customers and providers to connect and to offer a clear experience for tracking and completing requests.'],
                ]],
            ],
        ];

        return $pages[$slug];
    }
}
