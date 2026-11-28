<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AudienceType;
use App\Http\Controllers\Controller;
use App\Models\ComplaintType;
use App\Models\ContentPage;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContentManagementController extends Controller
{
    private const AUDIENCES = ['user', 'wensh'];

    private const PAGE_SLUGS = ['terms-and-conditions', 'privacy-policy', 'about-us'];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'audience' => ['sometimes', Rule::in(self::AUDIENCES)],
        ]);
        $audience = AudienceType::from($validated['audience'] ?? AudienceType::User->value);

        return view('admin.content.index', [
            'audience' => $audience,
            'faqs' => Faq::query()->where('audience', $audience)->orderBy('sort_order')->orderBy('id')->get(),
            'pages' => ContentPage::query()->where('audience', $audience)->orderBy('slug')->get(),
            'complaintTypes' => ComplaintType::query()->where('audience', $audience)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function updatePage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audience' => ['required', Rule::in(self::AUDIENCES)],
            'slug' => ['required', Rule::in(self::PAGE_SLUGS)],
            'content' => ['required', 'array:ar,en'],
            'content.ar' => ['required', 'array:title,last_updated,sections_json'],
            'content.en' => ['required', 'array:title,last_updated,sections_json'],
            'content.*.title' => ['required', 'string', 'max:255'],
            'content.*.last_updated' => ['required', 'date_format:Y-m-d'],
            'content.*.sections_json' => ['required', 'json'],
        ]);

        $content = [];

        foreach (['ar', 'en'] as $locale) {
            $sections = json_decode($validated['content'][$locale]['sections_json'], true, 512, JSON_THROW_ON_ERROR);
            Validator::make(
                ['sections' => $sections],
                [
                    'sections' => ['required', 'array', 'min:1'],
                    'sections.*' => ['required', 'array:title,body'],
                    'sections.*.title' => ['required', 'string', 'max:255'],
                    'sections.*.body' => ['required', 'string', 'max:10000'],
                ],
            )->validate();

            $content[$locale] = [
                'title' => $validated['content'][$locale]['title'],
                'last_updated' => $validated['content'][$locale]['last_updated'],
                'sections' => $sections,
            ];
        }

        ContentPage::query()->updateOrCreate(
            ['audience' => $validated['audience'], 'slug' => $validated['slug']],
            ['content' => $content],
        );

        return $this->redirectToAudience($validated['audience'], __('admin.content.page_saved'));
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->faqRules());

        Faq::query()->create([
            'audience' => $validated['audience'],
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'sort_order' => $validated['sort_order'],
        ]);

        return $this->redirectToAudience($validated['audience'], __('admin.content.faq_saved'));
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validate($this->faqRules());
        abort_unless($faq->audience->value === $validated['audience'], 404);

        $faq->update([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'sort_order' => $validated['sort_order'],
        ]);

        return $this->redirectToAudience($validated['audience'], __('admin.content.faq_saved'));
    }

    public function destroyFaq(Request $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validate(['audience' => ['required', Rule::in(self::AUDIENCES)]]);
        abort_unless($faq->audience->value === $validated['audience'], 404);

        $faq->delete();

        return $this->redirectToAudience($validated['audience'], __('admin.content.faq_deleted'));
    }

    public function storeComplaintType(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->complaintTypeRules());

        ComplaintType::query()->create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return $this->redirectToAudience($validated['audience'], __('admin.content.complaint_type_saved'));
    }

    public function updateComplaintType(Request $request, ComplaintType $complaintType): RedirectResponse
    {
        $validated = $request->validate($this->complaintTypeRules());
        abort_unless($complaintType->audience->value === $validated['audience'], 404);

        $complaintType->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return $this->redirectToAudience($validated['audience'], __('admin.content.complaint_type_saved'));
    }

    public function destroyComplaintType(Request $request, ComplaintType $complaintType): RedirectResponse
    {
        $validated = $request->validate(['audience' => ['required', Rule::in(self::AUDIENCES)]]);
        abort_unless($complaintType->audience->value === $validated['audience'], 404);
        if ($complaintType->complaints()->exists()) {
            throw ValidationException::withMessages([
                'complaint_type' => __('admin.content.complaint_type_in_use'),
            ]);
        }

        $complaintType->delete();

        return $this->redirectToAudience($validated['audience'], __('admin.content.complaint_type_deleted'));
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    private function faqRules(): array
    {
        return [
            'audience' => ['required', Rule::in(self::AUDIENCES)],
            'question' => ['required', 'array:ar,en'],
            'question.ar' => ['required', 'string', 'max:1000'],
            'question.en' => ['required', 'string', 'max:1000'],
            'answer' => ['required', 'array:ar,en'],
            'answer.ar' => ['required', 'string', 'max:5000'],
            'answer.en' => ['required', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
        ];
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    private function complaintTypeRules(): array
    {
        return [
            'audience' => ['required', Rule::in(self::AUDIENCES)],
            'name' => ['required', 'array:ar,en'],
            'name.ar' => ['required', 'string', 'max:255'],
            'name.en' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array:ar,en'],
            'description.ar' => ['nullable', 'string', 'max:1000'],
            'description.en' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function redirectToAudience(string $audience, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.content.index', ['audience' => $audience])
            ->with('status', $message);
    }
}
