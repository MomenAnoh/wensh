<?php

namespace App\Repositories\User;

use App\Models\Faq;

class ContentRepository
{
    /**
     * @return array<int, array{id: int, question: string, answer: string}>
     */
    public function faqs(): array
    {
        $locale = app()->getLocale();

        return Faq::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'question', 'answer'])
            ->map(fn (Faq $faq): array => [
                'id' => $faq->id,
                'question' => $faq->question[$locale] ?? $faq->question['en'] ?? '',
                'answer' => $faq->answer[$locale] ?? $faq->answer['en'] ?? '',
            ])
            ->all();
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function termsAndConditions(): array
    {
        return __('content.pages.terms-and-conditions');
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function privacyPolicy(): array
    {
        return __('content.pages.privacy-policy');
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function aboutUs(): array
    {
        return __('content.pages.about-us');
    }
}
