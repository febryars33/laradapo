<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return (string) config('dapodik.prefix', 'dapodik_').'schools';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sks' => 'boolean',
            'synced' => 'boolean',
            'attributes' => 'array',
        ];
    }

    /**
     * @return HasMany<Staff, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class, 'institution', 'uuid');
    }

    /**
     * @return HasMany<Account, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class, 'institution', 'uuid');
    }
}
