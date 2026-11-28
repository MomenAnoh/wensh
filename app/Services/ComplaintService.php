<?php

namespace App\Services;

use App\Enums\AudienceType;
use App\Models\Complaint;
use App\Models\ComplaintType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ComplaintService
{
    /**
     * @param  array{complaint_type_id: int, description: string, image?: UploadedFile|null}  $data
     */
    public function create(AudienceType $audience, int $actorId, array $data): Complaint
    {
        $imagePath = null;

        try {
            if (($data['image'] ?? null) instanceof UploadedFile) {
                $imagePath = $data['image']->store('complaints', 'public');

                if ($imagePath === false) {
                    throw new RuntimeException('Complaint image could not be stored.');
                }
            }

            return Complaint::query()->create([
                'complaint_type_id' => $data['complaint_type_id'],
                'user_id' => $audience === AudienceType::User ? $actorId : null,
                'wensh_id' => $audience === AudienceType::Wensh ? $actorId : null,
                'description' => $data['description'],
                'image' => $imagePath,
            ])->load('complaintType');
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }
    }

    /**
     * @return Collection<int, ComplaintType>
     */
    public function types(AudienceType $audience): Collection
    {
        return ComplaintType::query()
            ->where('audience', $audience)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
