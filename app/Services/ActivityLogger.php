<?php

namespace App\Services;

use App\Enums\ActivityCategory;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\User;
use App\Models\Wensh;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    /**
     * Guards that can identify who performed an action.
     *
     * @var list<string>
     */
    private const GUARDS = ['admin', 'api', 'wensh'];

    /**
     * Record one action. The causer defaults to whoever is signed in on this request.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        ActivityCategory $category,
        string $event,
        ?Model $subject = null,
        array $properties = [],
        ?Model $causer = null,
        ?string $subjectLabel = null,
    ): ActivityLog {
        $causer ??= $this->currentCauser();

        return ActivityLog::query()->create([
            'category' => $category,
            'event' => $event,
            'causer_type' => $causer?->getMorphClass(),
            'causer_id' => $causer?->getKey(),
            'causer_name' => $this->limit($causer === null ? null : self::nameOf($causer)),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $this->limit($subjectLabel ?? ($subject === null ? null : self::nameOf($subject))),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, '') ?: null,
        ]);
    }

    /**
     * A short name for a record that still makes sense after the record is gone.
     */
    public static function nameOf(Model $model): string
    {
        $phone = trim($model->getAttribute('phone_code').' '.$model->getAttribute('phone'));

        return match (true) {
            $model instanceof Admin => $model->name,
            $model instanceof User => $model->name ?: ($phone ?: '#'.$model->getKey()),
            $model instanceof Wensh => $model->full_name ?: ($phone ?: '#'.$model->getKey()),
            default => $model->getAttribute('name_'.app()->getLocale()) ?? '#'.$model->getKey(),
        };
    }

    /**
     * Only looks at users this request has already authenticated, so logging never triggers a login check.
     */
    private function currentCauser(): ?Model
    {
        foreach (self::GUARDS as $guard) {
            if (Auth::guard($guard)->hasUser()) {
                return Auth::guard($guard)->user();
            }
        }

        return null;
    }

    private function limit(?string $value): ?string
    {
        return $value === null ? null : Str::limit($value, 250);
    }
}
