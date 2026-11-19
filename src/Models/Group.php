<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'groups';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'moving' => 'boolean',
            'synced' => 'boolean',
            'attributes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Staff, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff', 'uuid');
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'space', 'uuid');
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'classroom', 'uuid');
    }

    /**
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'classroom', 'uuid');
    }

    /**
     * @return BelongsToMany<Course, $this>
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(
            Course::class,
            (string) config('dapodik.prefix', 'dapodik_').'lessons',
            'classroom',
            'subject',
            'uuid',
            'code',
        );
    }

    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            Student::class,
            (string) config('dapodik.prefix', 'dapodik_').'members',
            'classroom',
            'pupil',
            'uuid',
            'uuid',
        )->using(Member::class)->withPivot(['uuid', 'admission', 'synced']);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSemester(Builder $query, string $semester): Builder
    {
        return $query->where('semester', $semester);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeGrade(Builder $query, int $grade): Builder
    {
        return $query->where('grade', $grade);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('type', 'Kelas');
    }
}
