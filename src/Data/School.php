<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Casts\RegionMeta;
use Snairbef\Laradapo\Support\Normalize;

final readonly class School
{
    /**
     * School UUID from Dapodik (sekolah_id).
     */
    public string $id;

    /**
     * National school identification number (NPSN).
     */
    public string $npsn;

    /**
     * School statistical number (NSS).
     */
    public ?string $nss;

    /**
     * Official school name.
     */
    public string $name;

    /**
     * Education level label.
     */
    public ?string $level;

    /**
     * School status label.
     */
    public ?string $status;

    /**
     * Main street address.
     */
    public ?string $address;

    /**
     * Postal code.
     */
    public ?string $postalCode;

    /**
     * Region code from Dapodik.
     */
    public ?string $regionCode;

    /**
     * Normalized mobile phone number (+628...).
     */
    public ?string $phone;

    /**
     * Fax number.
     */
    public ?string $fax;

    /**
     * Official email address.
     */
    public ?string $email;

    /**
     * Official website URL.
     */
    public ?string $website;

    /**
     * SKS curriculum flag.
     */
    public bool $sks;

    /**
     * Geographic latitude.
     */
    public ?string $latitude;

    /**
     * Geographic longitude.
     */
    public ?string $longitude;

    /**
     * Sync status to Dapodik server.
     */
    public bool $synced;

    /**
     * Regional metadata value object.
     */
    public RegionMeta $meta;

    /**
     * Additional reference codes and raw fields.
     *
     * @var array<string, mixed>|null
     */
    public ?array $attributes;

    /**
     * Create a new School DTO instance.
     *
     * @param  array<string, mixed>|null  $attributes
     */
    public function __construct(
        string $id,
        string $npsn,
        ?string $nss,
        string $name,
        ?string $level,
        ?string $status,
        ?string $address,
        ?string $postalCode,
        ?string $regionCode,
        ?string $phone,
        ?string $fax,
        ?string $email,
        ?string $website,
        bool $sks,
        ?string $latitude,
        ?string $longitude,
        bool $synced,
        RegionMeta $meta,
        ?array $attributes = null,
    ) {
        $this->id = $id;
        $this->npsn = $npsn;
        $this->nss = $nss;
        $this->name = $name;
        $this->level = $level;
        $this->status = $status;
        $this->address = $address;
        $this->postalCode = $postalCode;
        $this->regionCode = $regionCode;
        $this->phone = $phone;
        $this->fax = $fax;
        $this->email = $email;
        $this->website = $website;
        $this->sks = $sks;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->synced = $synced;
        $this->meta = $meta;
        $this->attributes = $attributes;
    }

    /**
     * Build a School DTO from a raw Dapodik row.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $id = Normalize::text($row['sekolah_id'] ?? null);
        $npsn = Normalize::text($row['npsn'] ?? null);
        $name = Normalize::upper($row['nama'] ?? null);

        if ($id === null || $npsn === null || $name === null) {
            return null;
        }

        $meta = new RegionMeta(
            province: Normalize::text($row['provinsi'] ?? null),
            city: Normalize::text($row['kabupaten_kota'] ?? null),
            district: Normalize::text($row['kecamatan'] ?? null),
            village: Normalize::text($row['desa_kelurahan'] ?? null),
            hamlet: Normalize::text($row['dusun'] ?? null),
            rw: Normalize::text($row['rw'] ?? null),
            rt: Normalize::text($row['rt'] ?? null),
        );

        $codes = array_filter([
            'level' => Normalize::text($row['bentuk_pendidikan_id'] ?? null),
            'status' => Normalize::text($row['status_sekolah'] ?? null),
        ], static fn (mixed $value): bool => $value !== null);

        $rawLandline = Normalize::text($row['nomor_telepon'] ?? null);
        $mobile = Normalize::mobilePhone($row['nomor_telepon'] ?? null);

        $attributes = array_filter([
            'landline' => $mobile === null ? $rawLandline : null,
            'codes' => $codes === [] ? null : $codes,
        ], static fn (mixed $value): bool => $value !== null);

        return new self(
            id: $id,
            npsn: $npsn,
            nss: Normalize::text($row['nss'] ?? null),
            name: $name,
            level: Normalize::text($row['bentuk_pendidikan_id_str'] ?? null),
            status: Normalize::text($row['status_sekolah_str'] ?? null),
            address: Normalize::text($row['alamat_jalan'] ?? null),
            postalCode: Normalize::text($row['kode_pos'] ?? null),
            regionCode: Normalize::text($row['kode_wilayah'] ?? null),
            phone: $mobile,
            fax: Normalize::text($row['nomor_fax'] ?? null),
            email: Normalize::lower($row['email'] ?? null),
            website: Normalize::text($row['website'] ?? null),
            sks: Normalize::bool($row['is_sks'] ?? false),
            latitude: Normalize::text($row['lintang'] ?? null),
            longitude: Normalize::text($row['bujur'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
            meta: $meta,
            attributes: $attributes === [] ? null : $attributes,
        );
    }

    /**
     * Transform DTO into database column values.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'id' => $this->id,
            'npsn' => $this->npsn,
            'nss' => $this->nss,
            'name' => $this->name,
            'level' => $this->level,
            'status' => $this->status,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'region_code' => $this->regionCode,
            'phone' => $this->phone,
            'fax' => $this->fax,
            'email' => $this->email,
            'website' => $this->website,
            'sks' => $this->sks,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'synced' => $this->synced,
            'meta' => $this->meta->toArray(),
            'attributes' => $this->attributes,
        ];
    }
}
