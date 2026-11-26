<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Snairbef\Laradapo\Casts\RegionMeta;

/**
 * @property string $id
 * @property string $npsn
 * @property string|null $nss
 * @property string $name
 * @property string|null $level
 * @property string|null $status
 * @property string|null $address
 * @property string|null $postal_code
 * @property string|null $region_code
 * @property string|null $phone
 * @property string|null $fax
 * @property string|null $email
 * @property string|null $website
 * @property bool $sks
 * @property string|null $latitude
 * @property string|null $longitude
 * @property bool $synced
 * @property RegionMeta|null $meta
 * @property array<string, mixed>|null $attributes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class School extends Model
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
        'npsn',
        'nss',
        'name',
        'level',
        'status',
        'address',
        'postal_code',
        'region_code',
        'phone',
        'fax',
        'email',
        'website',
        'sks',
        'latitude',
        'longitude',
        'synced',
        'meta',
        'attributes',
    ];

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'schools';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sks' => 'boolean',
            'synced' => 'boolean',
            'meta' => RegionMeta::class,
            'attributes' => 'array',
        ];
    }
}
