<?php

namespace Database\Seeders;

use App\Enums\AudienceType;
use App\Models\ComplaintType;
use Illuminate\Database\Seeder;

class ComplaintTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            AudienceType::User->value => [
                ['name' => ['ar' => 'مشكلة في الخدمة', 'en' => 'Service issue'], 'description' => ['ar' => 'مشكلة أثناء تنفيذ الخدمة.', 'en' => 'An issue while the service was being provided.']],
                ['name' => ['ar' => 'مشكلة في الدفع', 'en' => 'Payment issue'], 'description' => ['ar' => 'مشكلة متعلقة بالدفع أو الرسوم.', 'en' => 'A question or issue about a payment or charge.']],
                ['name' => ['ar' => 'مشكلة في التطبيق', 'en' => 'App issue'], 'description' => ['ar' => 'مشكلة تقنية أثناء استخدام التطبيق.', 'en' => 'A technical issue while using the app.']],
                ['name' => ['ar' => 'أخرى', 'en' => 'Other'], 'description' => ['ar' => 'أي مشكلة أخرى.', 'en' => 'Any other issue.']],
            ],
            AudienceType::Wensh->value => [
                ['name' => ['ar' => 'مشكلة في الطلب', 'en' => 'Request issue'], 'description' => ['ar' => 'مشكلة متعلقة بطلب أو تفاصيله.', 'en' => 'An issue with a request or its details.']],
                ['name' => ['ar' => 'مشكلة في الحساب', 'en' => 'Account issue'], 'description' => ['ar' => 'مشكلة متعلقة بالحساب أو مراجعته.', 'en' => 'An issue with your account or its review.']],
                ['name' => ['ar' => 'مشكلة في الدفع', 'en' => 'Payment issue'], 'description' => ['ar' => 'مشكلة متعلقة بالمستحقات أو الدفع.', 'en' => 'An issue with a payment or your earnings.']],
                ['name' => ['ar' => 'مشكلة في التطبيق', 'en' => 'App issue'], 'description' => ['ar' => 'مشكلة تقنية أثناء استخدام التطبيق.', 'en' => 'A technical issue while using the app.']],
                ['name' => ['ar' => 'أخرى', 'en' => 'Other'], 'description' => ['ar' => 'أي مشكلة أخرى.', 'en' => 'Any other issue.']],
            ],
        ];

        foreach ($types as $audience => $audienceTypes) {
            foreach ($audienceTypes as $sortOrder => $type) {
                ComplaintType::query()->firstOrCreate(
                    ['audience' => $audience, 'name->en' => $type['name']['en']],
                    [...$type, 'sort_order' => $sortOrder + 1, 'is_active' => true],
                );
            }
        }
    }
}
