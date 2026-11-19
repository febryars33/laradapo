<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'lessons';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours' => 'integer',
            'synced' => 'boolean',
            'attributes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'classroom', 'uuid');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'subject', 'code');
    }

    /**
     * @return BelongsTo<Staff, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff', 'uuid');
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'root', 'uuid');
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'root', 'uuid');
    }
}
