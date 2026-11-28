<?php

namespace App\Services\User;

use App\Enums\AudienceType;
use App\Repositories\User\ContentRepository;

class ContentService
{
    public function __construct(private readonly ContentRepository $contentRepository) {}

    /**
     * @return array<int, array{id: int, question: string, answer: string}>
     */
    public function faqs(AudienceType $audience = AudienceType::User): array
    {
        return $this->contentRepository->faqs($audience);
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function termsAndConditions(AudienceType $audience = AudienceType::User): array
    {
        return $this->contentRepository->termsAndConditions($audience);
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function privacyPolicy(AudienceType $audience = AudienceType::User): array
    {
        return $this->contentRepository->privacyPolicy($audience);
    }

    /**
     * @return array{title: string, last_updated: string, sections: array<int, array{title: string, body: string}>}
     */
    public function aboutUs(AudienceType $audience = AudienceType::User): array
    {
        return $this->contentRepository->aboutUs($audience);
    }
}
