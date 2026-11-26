<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string|null $teacher_id
 * @property string|null $room_id
 * @property string $name
 * @property int|null $grade
 * @property string|null $type
 * @property string|null $semester
 * @property bool $moving
 * @property bool $synced
 * @property array<string, mixed>|null $attributes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Group extends Model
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
        'teacher_id',
        'room_id',
        'name',
        'grade',
        'type',
        'semester',
        'moving',
        'synced',
        'attributes',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'groups';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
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
     * Get homeroom teacher assigned to this study group.
     *
     * @return BelongsTo<Staff, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'teacher_id', 'id');
    }

    /**
     * Get assigned room for this study group.
     *
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id', 'id');
    }

    /**
     * Get lessons scheduled in this study group.
     *
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'group_id', 'id');
    }

    /**
     * Get member rows belonging to this study group.
     *
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'group_id', 'id');
    }

    /**
     * Get students enrolled in this study group.
     *
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        $prefix = (string) config('dapodik.prefix', 'dapodik_');

        return $this->belongsToMany(
            Student::class,
            $prefix.'members',
            'group_id',
            'student_id',
            'id',
            'id',
        )->withPivot(['id', 'admission', 'synced'])->withTimestamps();
    }
}
