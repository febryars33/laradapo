<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Snairbef\Laradapo\Enums\Gender;

/**
 * @property string $id
 * @property string|null $assignment_id
 * @property string $name
 * @property Gender|null $gender
 * @property string|null $birthplace
 * @property Carbon|null $birthdate
 * @property string|null $religion
 * @property string|null $nuptk
 * @property string|null $nip
 * @property string|null $nik
 * @property string|null $type_id
 * @property string|null $type
 * @property string|null $position
 * @property string|null $employment_status
 * @property string|null $phone
 * @property string|null $email
 * @property bool $active
 * @property bool $synced
 * @property array<string, mixed>|null $attributes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Staff extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'assignment_id',
        'name',
        'gender',
        'birthplace',
        'birthdate',
        'religion',
        'nuptk',
        'nip',
        'nik',
        'type_id',
        'type',
        'position',
        'employment_status',
        'phone',
        'email',
        'active',
        'synced',
        'attributes',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'staff';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birthdate' => 'date',
            'active' => 'boolean',
            'synced' => 'boolean',
            'attributes' => 'array',
        ];
    }

    /**
     * Scope query to teachers (Guru).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeTeachers(Builder $query): Builder
    {
        return $query->where(static function (Builder $builder): void {
            $builder->where('type_id', '92')
                ->orWhere('type', 'Guru');
        });
    }

    /**
     * Scope query to non-teaching staff / employees (Tenaga Kependidikan).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeEmployees(Builder $query): Builder
    {
        return $query->where(static function (Builder $builder): void {
            $builder->where('type_id', '93')
                ->orWhere('type', 'Tenaga Kependidikan');
        });
    }

    /**
     * Get study groups where this staff member is homeroom teacher.
     *
     * @return HasMany<Group, $this>
     */
    public function homerooms(): HasMany
    {
        return $this->hasMany(Group::class, 'teacher_id', 'id');
    }

    /**
     * Get lessons taught by this staff member.
     *
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'teacher_id', 'id');
    }
}
