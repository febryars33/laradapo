<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

final readonly class School
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $uuid,
        public string $npsn,
        public ?string $nss,
        public string $name,
        public ?string $level,
        public ?string $status,
        public ?string $phone,
        public ?string $email,
        public ?string $website,
        public bool $sks,
        public bool $synced,
        public array $attributes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function from(array $row): self
    {
        return new self(
            uuid: (string) ($row['sekolah_id'] ?? ''),
            npsn: (string) ($row['npsn'] ?? ''),
            nss: self::text($row['nss'] ?? null),
            name: (string) ($row['nama'] ?? ''),
            level: self::text($row['bentuk_pendidikan_id_str'] ?? null),
            status: self::text($row['status_sekolah_str'] ?? null),
            phone: self::text($row['nomor_telepon'] ?? null),
            email: self::text($row['email'] ?? null),
            website: self::text($row['website'] ?? null),
            sks: (bool) ($row['is_sks'] ?? false),
            synced: (bool) ($row['is_sync_to_server'] ?? false),
            attributes: [
                'address' => self::text($row['alamat_jalan'] ?? null),
                'rt' => self::text($row['rt'] ?? null),
                'rw' => self::text($row['rw'] ?? null),
                'hamlet' => self::text($row['dusun'] ?? null),
                'village' => self::text($row['desa_kelurahan'] ?? null),
                'district' => self::text($row['kecamatan'] ?? null),
                'city' => self::text($row['kabupaten_kota'] ?? null),
                'province' => self::text($row['provinsi'] ?? null),
                'postal' => self::text($row['kode_pos'] ?? null),
                'region' => self::text($row['kode_wilayah'] ?? null),
                'fax' => self::text($row['nomor_fax'] ?? null),
                'latitude' => self::decimal($row['lintang'] ?? null),
                'longitude' => self::decimal($row['bujur'] ?? null),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'npsn' => $this->npsn,
            'nss' => $this->nss,
            'name' => $this->name,
            'level' => $this->level,
            'status' => $this->status,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'sks' => $this->sks,
            'synced' => $this->synced,
            'attributes' => $this->attributes,
        ];
    }

    private static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private static function decimal(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
