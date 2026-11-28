<?php

namespace Database\Seeders;

use App\Enums\AudienceType;
use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faqs = [
            [
                'audience' => AudienceType::User,
                'question' => ['ar' => 'إزاي أطلب خدمة ونش؟', 'en' => 'How do I request a towing service?'],
                'answer' => ['ar' => 'افتح التطبيق، حدّد موقعك وبيانات عربيتك، واختار الخدمة المناسبة ثم أكّد الطلب.', 'en' => 'Open the app, set your location and vehicle details, choose the required service, and confirm your request.'],
            ],
            [
                'audience' => AudienceType::User,
                'question' => ['ar' => 'إمتى هعرف تكلفة الخدمة؟', 'en' => 'When will I know the service price?'],
                'answer' => ['ar' => 'هتظهر لك التكلفة قبل تأكيد الطلب، وقد تستقبل عروضًا من مقدمي الخدمة.', 'en' => 'The price is shown before you confirm. You may also receive offers from service providers.'],
            ],
            [
                'audience' => AudienceType::User,
                'question' => ['ar' => 'إيه طرق الدفع المتاحة؟', 'en' => 'Which payment methods are available?'],
                'answer' => ['ar' => 'طرق الدفع المتاحة للطلب بتظهر لك داخل التطبيق قبل تأكيده.', 'en' => 'The payment methods available for your request are shown in the app before confirmation.'],
            ],
            [
                'audience' => AudienceType::User,
                'question' => ['ar' => 'أتابع حالة طلبي منين؟', 'en' => 'Where can I track my request?'],
                'answer' => ['ar' => 'تقدر تتابع حالة الطلب وتفاصيله من صفحة الطلبات في التطبيق.', 'en' => 'You can track the status and details of your request from the Orders page in the app.'],
            ],
            [
                'audience' => AudienceType::User,
                'question' => ['ar' => 'إزاي ألغي الطلب؟', 'en' => 'How can I cancel a request?'],
                'answer' => ['ar' => 'تقدر تلغي الطلب حسب حالته وسياسة الإلغاء الموضحة في التطبيق، وقد تُطبق رسوم إلغاء.', 'en' => 'You can cancel a request according to its status and the cancellation policy shown in the app. A cancellation fee may apply.'],
            ],
            [
                'audience' => AudienceType::Wensh,
                'question' => ['ar' => 'إزاي أستقبل طلبات جديدة؟', 'en' => 'How do I receive new service requests?'],
                'answer' => ['ar' => 'تأكد من تفعيل حسابك ومنح التطبيق صلاحية الموقع، ثم تابع الطلبات المتاحة من صفحة الطلبات.', 'en' => 'Keep your account active and location permission enabled, then review available requests in the app.'],
            ],
            [
                'audience' => AudienceType::Wensh,
                'question' => ['ar' => 'إزاي أرسل عرض سعر؟', 'en' => 'How do I send a price offer?'],
                'answer' => ['ar' => 'افتح الطلب المناسب وأرسل عرض السعر من تفاصيل الطلب.', 'en' => 'Open a suitable request and submit your price from its details.'],
            ],
            [
                'audience' => AudienceType::Wensh,
                'question' => ['ar' => 'إمتى أقدر أبدأ استخدام حسابي؟', 'en' => 'When can I start using my account?'],
                'answer' => ['ar' => 'بعد إرسال بيانات التسجيل ومراجعتها والموافقة عليها من الإدارة.', 'en' => 'After you submit your registration details and the administration approves your account.'],
            ],
            [
                'audience' => AudienceType::Wensh,
                'question' => ['ar' => 'إزاي أتواصل بخصوص مشكلة؟', 'en' => 'How do I report a problem?'],
                'answer' => ['ar' => 'اختار نوع المشكلة من صفحة الشكاوى واكتب التفاصيل، ويمكنك إضافة صورة اختيارية.', 'en' => 'Choose a problem type on the complaints page and describe the issue. You may also attach an optional image.'],
            ],
        ];

        $sortOrders = [AudienceType::User->value => 0, AudienceType::Wensh->value => 0];

        foreach ($faqs as $faq) {
            $sortOrders[$faq['audience']->value]++;

            Faq::query()->firstOrCreate(
                [
                    'audience' => $faq['audience'],
                    'question->en' => $faq['question']['en'],
                ],
                [...$faq, 'sort_order' => $sortOrders[$faq['audience']->value]],
            );
        }
    }
}
