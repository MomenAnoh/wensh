<?php

namespace Database\Seeders;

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
                'question' => ['ar' => 'إزاي أطلب خدمة ونش؟', 'en' => 'How do I request a towing service?'],
                'answer' => ['ar' => 'افتح التطبيق، حدّد موقعك وبيانات عربيتك، واختار الخدمة المناسبة ثم أكّد الطلب.', 'en' => 'Open the app, set your location and vehicle details, choose the required service, and confirm your request.'],
            ],
            [
                'question' => ['ar' => 'إمتى هعرف تكلفة الخدمة؟', 'en' => 'When will I know the service price?'],
                'answer' => ['ar' => 'هتظهر لك التكلفة قبل تأكيد الطلب، وقد تستقبل عروضًا من مقدمي الخدمة.', 'en' => 'The price is shown before you confirm. You may also receive offers from service providers.'],
            ],
            [
                'question' => ['ar' => 'إيه طرق الدفع المتاحة؟', 'en' => 'Which payment methods are available?'],
                'answer' => ['ar' => 'طرق الدفع المتاحة للطلب بتظهر لك داخل التطبيق قبل تأكيده.', 'en' => 'The payment methods available for your request are shown in the app before confirmation.'],
            ],
            [
                'question' => ['ar' => 'أتابع حالة طلبي منين؟', 'en' => 'Where can I track my request?'],
                'answer' => ['ar' => 'تقدر تتابع حالة الطلب وتفاصيله من صفحة الطلبات في التطبيق.', 'en' => 'You can track the status and details of your request from the Orders page in the app.'],
            ],
            [
                'question' => ['ar' => 'إزاي ألغي الطلب؟', 'en' => 'How can I cancel a request?'],
                'answer' => ['ar' => 'تقدر تلغي الطلب حسب حالته وسياسة الإلغاء الموضحة في التطبيق، وقد تُطبق رسوم إلغاء.', 'en' => 'You can cancel a request according to its status and the cancellation policy shown in the app. A cancellation fee may apply.'],
            ],
        ];

        foreach ($faqs as $sortOrder => $faq) {
            Faq::query()->updateOrCreate(
                ['question->en' => $faq['question']['en']],
                [...$faq, 'sort_order' => $sortOrder + 1],
            );
        }
    }
}
