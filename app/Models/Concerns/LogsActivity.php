<?php

namespace App\Models\Concerns;

use App\Enums\ActivityCategory;
use App\Models\User;
use App\Models\Wensh;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Records every create, update, delete and restore made through the model in the activity log.
 */
trait LogsActivity
{
    /**
     * The section of the activity log this model belongs to.
     */
    abstract public function activityCategory(): ActivityCategory;

    public static function bootLogsActivity(): void
    {
        static::created(function (self $model): void {
            $model->recordActivity('created', ['new' => $model->loggableAttributes($model->getAttributes())]);
        });

        static::updated(function (self $model): void {
            $new = $model->loggableAttributes($model->getChanges());

            if ($new === []) {
                return;
            }

            $old = collect($new)->map(fn (mixed $value, string $key): mixed => $model->loggableValue($model->getRawOriginal($key)))->all();

            $model->recordActivity($model->activityUpdateEvent(), ['old' => $old, 'new' => $new]);
        });

        static::deleted(function (self $model): void {
            $model->recordActivity('deleted', ['old' => $model->loggableAttributes($model->getAttributes())]);
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(function (self $model): void {
                $model->recordActivity('restored');
            });
        }
    }

    /**
     * The event name for an update; models override it to name meaningful transitions.
     */
    protected function activityUpdateEvent(): string
    {
        return 'updated';
    }

    /**
     * Attributes that are secret or change too often to be worth a log entry.
     *
     * @return list<string>
     */
    protected function activityIgnoredAttributes(): array
    {
        return [
            'id', 'password', 'remember_token', 'created_at', 'updated_at', 'deleted_at',
            'current_latitude', 'current_longitude',
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     */
    private function recordActivity(string $event, array $properties = []): void
    {
        // Someone who has just signed up is not signed in yet: the new account is its own causer.
        $isSignUp = $event === 'created' && ($this instanceof User || $this instanceof Wensh);

        app(ActivityLogger::class)->log(
            $this->activityCategory(),
            $event,
            $this,
            $properties,
            $isSignUp ? $this : null,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function loggableAttributes(array $attributes): array
    {
        return collect($attributes)
            ->except($this->activityIgnoredAttributes())
            ->map(fn (mixed $value): mixed => $this->loggableValue($value))
            ->all();
    }

    private function loggableValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return is_string($value) ? Str::limit($value, 200) : $value;
    }
}
