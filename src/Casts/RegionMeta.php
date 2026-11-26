<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Casts;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use JsonSerializable;

final readonly class RegionMeta implements Castable, JsonSerializable
{
    /**
     * Province label from Dapodik region data.
     */
    public ?string $province;

    /**
     * Regency or city label from Dapodik region data.
     */
    public ?string $city;

    /**
     * Subdistrict label from Dapodik region data.
     */
    public ?string $district;

    /**
     * Village or ward label from Dapodik region data.
     */
    public ?string $village;

    /**
     * Hamlet label from Dapodik region data.
     */
    public ?string $hamlet;

    /**
     * Community unit (RW) label from Dapodik region data.
     */
    public ?string $rw;

    /**
     * Neighborhood unit (RT) label from Dapodik region data.
     */
    public ?string $rt;

    /**
     * Create a new RegionMeta value object.
     */
    public function __construct(
        ?string $province = null,
        ?string $city = null,
        ?string $district = null,
        ?string $village = null,
        ?string $hamlet = null,
        ?string $rw = null,
        ?string $rt = null,
    ) {
        $this->province = $province;
        $this->city = $city;
        $this->district = $district;
        $this->village = $village;
        $this->hamlet = $hamlet;
        $this->rw = $rw;
        $this->rt = $rt;
    }

    /**
     * Build RegionMeta from an associative array.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function fromArray(array $attributes): self
    {
        return new self(
            province: isset($attributes['province']) && is_string($attributes['province']) ? $attributes['province'] : null,
            city: isset($attributes['city']) && is_string($attributes['city']) ? $attributes['city'] : null,
            district: isset($attributes['district']) && is_string($attributes['district']) ? $attributes['district'] : null,
            village: isset($attributes['village']) && is_string($attributes['village']) ? $attributes['village'] : null,
            hamlet: isset($attributes['hamlet']) && is_string($attributes['hamlet']) ? $attributes['hamlet'] : null,
            rw: isset($attributes['rw']) && is_string($attributes['rw']) ? $attributes['rw'] : null,
            rt: isset($attributes['rt']) && is_string($attributes['rt']) ? $attributes['rt'] : null,
        );
    }

    /**
     * Convert RegionMeta into an associative array.
     *
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'province' => $this->province,
            'city' => $this->city,
            'district' => $this->district,
            'village' => $this->village,
            'hamlet' => $this->hamlet,
            'rw' => $this->rw,
            'rt' => $this->rt,
        ];
    }

    /**
     * Specify data which should be serialized to JSON.
     *
     * @return array<string, string|null>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Get the caster class for Eloquent attributes.
     *
     * @param  array<int, mixed>  $arguments
     * @return CastsAttributes<self, self|array<string, mixed>|string>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes
        {
            /**
             * Transform the attribute from the underlying model values.
             *
             * @param  array<string, mixed>  $attributes
             */
            public function get(Model $model, string $key, mixed $value, array $attributes): ?RegionMeta
            {
                if ($value === null) {
                    return null;
                }

                if ($value instanceof RegionMeta) {
                    return $value;
                }

                if (is_array($value)) {
                    return RegionMeta::fromArray($value);
                }

                if (! is_string($value) || trim($value) === '') {
                    return null;
                }

                $decoded = json_decode($value, true);

                if (! is_array($decoded)) {
                    return null;
                }

                /** @var array<string, mixed> $decoded */
                return RegionMeta::fromArray($decoded);
            }

            /**
             * Transform the attribute for storage in the database.
             *
             * @param  array<string, mixed>  $attributes
             * @return array<string, string|null>
             */
            public function set(Model $model, string $key, mixed $value, array $attributes): array
            {
                if ($value === null) {
                    return [$key => null];
                }

                if ($value instanceof RegionMeta) {
                    return [$key => json_encode($value->toArray(), JSON_THROW_ON_ERROR)];
                }

                if (is_array($value)) {
                    /** @var array<string, mixed> $value */
                    return [$key => json_encode(RegionMeta::fromArray($value)->toArray(), JSON_THROW_ON_ERROR)];
                }

                if (is_string($value)) {
                    $decoded = json_decode($value, true);

                    if (is_array($decoded)) {
                        /** @var array<string, mixed> $decoded */
                        return [$key => json_encode(RegionMeta::fromArray($decoded)->toArray(), JSON_THROW_ON_ERROR)];
                    }
                }

                throw new InvalidArgumentException("Invalid value provided for [{$key}] cast.");
            }
        };
    }
}
