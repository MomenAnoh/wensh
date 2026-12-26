<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['complaint_type_id', 'user_id', 'wensh_id', 'description', 'image', 'status'])]
class Complaint extends Model
{
    use LogsActivity;

    public function complaintType(): BelongsTo
    {
        return $this->belongsTo(ComplaintType::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wensh(): BelongsTo
    {
        return $this->belongsTo(Wensh::class);
    }

    public function activityCategory(): ActivityCategory
    {
        return ActivityCategory::Complaints;
    }
}
