<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Snairbef\Laradapo\Enums\Gender;

class Student extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'students';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birthdate' => 'date',
            'enrolled' => 'date',
            'grade' => 'integer',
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
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'pupil', 'uuid');
    }

    /**
     * @return BelongsToMany<Group, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(
            Group::class,
            (string) config('dapodik.prefix', 'dapodik_').'members',
            'pupil',
            'classroom',
            'uuid',
            'uuid',
        )->using(Member::class)->withPivot(['uuid', 'admission', 'synced']);
    }

    /**
     * @return HasOne<Account, $this>
     */
    public function account(): HasOne
    {
        return $this->hasOne(Account::class, 'pupil', 'uuid');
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
    public function scopeSemester(Builder $query, string $semester): Builder
    {
        return $query->where('semester', $semester);
    }
}
