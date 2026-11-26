<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string|null $code
 * @property string $name
 * @property string|null $kind_id
 * @property string|null $kind
 * @property int|null $floor
 * @property string|null $length
 * @property string|null $width
 * @property string|null $damage_score
 * @property string|null $damage_status
 * @property bool $synced
 * @property array<string, mixed>|null $attributes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Room extends Model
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
        'code',
        'name',
        'kind_id',
        'kind',
        'floor',
        'length',
        'width',
        'damage_score',
        'damage_status',
        'synced',
        'attributes',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'rooms';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'synced' => 'boolean',
            'attributes' => 'array',
        ];
    }

    /**
     * Scope query to classroom/theory rooms.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeClassrooms(Builder $query): Builder
    {
        return $query->where(static function (Builder $builder): void {
            $builder->where('kind_id', '1')
                ->orWhere('kind', 'Ruang Teori/Kelas');
        });
    }

    /**
     * Get study groups assigned to this room.
     *
     * @return HasMany<Group, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class, 'room_id', 'id');
    }
}
