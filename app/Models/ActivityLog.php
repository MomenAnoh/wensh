<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;

#[Fillable([
    'category',
    'event',
    'causer_type',
    'causer_id',
    'causer_name',
    'subject_type',
    'subject_id',
    'subject_label',
    'properties',
    'ip_address',
    'user_agent',
])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Who can perform an action, keyed by the value used in the log filters.
     *
     * @var array<string, class-string<Model>>
     */
    public const CAUSERS = [
        'admin' => Admin::class,
        'user' => User::class,
        'driver' => Wensh::class,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ActivityCategory::class,
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function causerKind(): string
    {
        return array_search($this->causer_type, self::CAUSERS, true) ?: 'system';
    }

    public function eventLabel(): string
    {
        return $this->translate('admin.activity.events.'.$this->event, $this->event);
    }

    public function subjectTypeLabel(): ?string
    {
        if ($this->subject_type === null) {
            return null;
        }

        $model = class_basename($this->subject_type);

        return $this->translate('admin.activity.models.'.$model, $model);
    }

    /**
     * The dashboard page of the record, when it has one.
     */
    public function subjectUrl(): ?string
    {
        return $this->subject_type === Order::class
            ? route('admin.orders.show', $this->subject_id)
            : null;
    }

    /**
     * @return list<array{field: string, old: string|null, new: string|null}>
     */
    public function changedFields(): array
    {
        $old = $this->properties['old'] ?? [];
        $new = $this->properties['new'] ?? [];

        return collect(array_keys([...$old, ...$new]))
            ->map(fn (string $field): array => [
                'field' => $field,
                'old' => $this->displayValue($old[$field] ?? null),
                'new' => $this->displayValue($new[$field] ?? null),
            ])
            ->all();
    }

    private function displayValue(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private function translate(string $key, string $fallback): string
    {
        return Lang::has($key) ? __($key) : $fallback;
    }
}
