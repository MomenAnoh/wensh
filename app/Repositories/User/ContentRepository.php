<?php

namespace App\Repositories\User;

use App\Enums\AudienceType;
use App\Models\ContentPage;
use App\Models\Faq;

class ContentRepository
{
    /**
     * @return array<int, array{id: int, question: string, answer: string}>
     */
    public function faqs(AudienceType $audience): array
    {
        $locale = app()->getLocale();

        return Faq::query()
            ->where('audience', $audience)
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
    public function termsAndConditions(AudienceType $audience): array
    {
        return $this->page('terms-and-conditions', $audience);
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function privacyPolicy(AudienceType $audience): array
    {
        return $this->page('privacy-policy', $audience);
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function aboutUs(AudienceType $audience): array
    {
        return $this->page('about-us', $audience);
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    private function page(string $slug, AudienceType $audience): array
    {
        $page = ContentPage::query()
            ->where('audience', $audience)
            ->where('slug', $slug)
            ->first();

        if ($page === null) {
            return __('content.pages.'.$slug);
        }

        return $page->content[app()->getLocale()]
            ?? $page->content['en']
            ?? __('content.pages.'.$slug);
    }
}
