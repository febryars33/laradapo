<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Snairbef\Laradapo\Enums\Gender;

/**
 * @property string $id
 * @property string|null $registration_id
 * @property string|null $group_id
 * @property string $name
 * @property string|null $nisn
 * @property string|null $nipd
 * @property string|null $nik
 * @property Gender|null $gender
 * @property string|null $birthplace
 * @property Carbon|null $birthdate
 * @property string|null $religion
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $father
 * @property string|null $mother
 * @property string|null $guardian
 * @property int|null $grade
 * @property string|null $semester
 * @property Carbon|null $enrolled_at
 * @property string|null $origin
 * @property bool $synced
 * @property array<string, mixed>|null $attributes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Student extends Model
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
        'registration_id',
        'group_id',
        'name',
        'nisn',
        'nipd',
        'nik',
        'gender',
        'birthplace',
        'birthdate',
        'religion',
        'address',
        'phone',
        'email',
        'father',
        'mother',
        'guardian',
        'grade',
        'semester',
        'enrolled_at',
        'origin',
        'synced',
        'attributes',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'students';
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
            'grade' => 'integer',
            'enrolled_at' => 'date',
            'synced' => 'boolean',
            'attributes' => 'array',
        ];
    }

    /**
     * Get primary study group of this student.
     *
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id', 'id');
    }

    /**
     * Get all memberships across study groups (regular class, extracurricular, etc.).
     *
     * @return HasMany<Member, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Member::class, 'student_id', 'id');
    }

    /**
     * Get all study groups this student belongs to.
     *
     * @return BelongsToMany<Group, $this>
     */
    public function groups(): BelongsToMany
    {
        $prefix = (string) config('dapodik.prefix', 'dapodik_');

        return $this->belongsToMany(
            Group::class,
            $prefix.'members',
            'student_id',
            'group_id',
            'id',
            'id',
        )->withPivot(['id', 'admission', 'synced'])->withTimestamps();
    }
}
