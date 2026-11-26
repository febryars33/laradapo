<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Enums\Gender;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Staff
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $id,
        public ?string $assignment_id,
        public string $name,
        public ?Gender $gender,
        public ?string $birthplace,
        public ?string $birthdate,
        public ?string $religion,
        public ?string $nuptk,
        public ?string $nip,
        public ?string $nik,
        public ?string $type_id,
        public ?string $type,
        public ?string $position,
        public ?string $employment_status,
        public ?string $phone,
        public ?string $email,
        public bool $active,
        public bool $synced,
        public array $attributes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $id = Normalize::text($row['ptk_id'] ?? null);
        $name = Normalize::upper($row['nama'] ?? null);

        if ($id === null || $name === null) {
            return null;
        }

        $gender = Gender::fromDapodik(Normalize::text($row['jenis_kelamin'] ?? null));
        $phoneRaw = Normalize::text($row['no_hp'] ?? null)
            ?? Normalize::text($row['nomor_telepon_seluler'] ?? null)
            ?? Normalize::text($row['no_telepon'] ?? null);

        $codes = array_filter([
            'religion' => Normalize::text($row['agama_id'] ?? null),
            'position' => Normalize::text($row['jabatan_ptk_id'] ?? null),
            'employment_status' => Normalize::text($row['status_kepegawaian_id'] ?? null),
        ], static fn (mixed $value): bool => $value !== null);

        $attributes = array_filter([
            'academic_year' => Normalize::text($row['tahun_ajaran_id'] ?? null),
            'home_base' => Normalize::bool($row['ptk_induk'] ?? false),
            'assignment_date' => Normalize::text($row['tanggal_surat_tugas'] ?? null),
            'education_level' => Normalize::text($row['pendidikan_terakhir'] ?? null),
            'major' => Normalize::text($row['bidang_studi_terakhir'] ?? null),
            'rank' => Normalize::text($row['pangkat_golongan_terakhir'] ?? null),
            'education_history' => is_array($row['rwy_pend_formal'] ?? null) ? $row['rwy_pend_formal'] : null,
            'rank_history' => is_array($row['rwy_kepangkatan'] ?? null) ? $row['rwy_kepangkatan'] : null,
            'raw_phone' => $phoneRaw,
            'landline' => Normalize::text($row['no_telepon'] ?? null),
            'codes' => $codes === [] ? null : $codes,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);

        return new self(
            id: $id,
            assignment_id: Normalize::text($row['ptk_terdaftar_id'] ?? null),
            name: $name,
            gender: $gender,
            birthplace: Normalize::upper($row['tempat_lahir'] ?? null),
            birthdate: Normalize::text($row['tanggal_lahir'] ?? null),
            religion: Normalize::text($row['agama_id_str'] ?? null),
            nuptk: Normalize::text($row['nuptk'] ?? null),
            nip: Normalize::text($row['nip'] ?? null),
            nik: Normalize::text($row['nik'] ?? null),
            type_id: Normalize::text($row['jenis_ptk_id'] ?? null),
            type: Normalize::text($row['jenis_ptk_id_str'] ?? null),
            position: Normalize::text($row['jabatan_ptk_id_str'] ?? null),
            employment_status: Normalize::text($row['status_kepegawaian_id_str'] ?? null),
            phone: Normalize::mobilePhone($phoneRaw),
            email: Normalize::lower($row['email'] ?? null),
            active: Normalize::text($row['tanggal_keluar'] ?? null) === null,
            synced: Normalize::bool($row['is_sync_to_server_ptk'] ?? $row['is_sync_to_server'] ?? false),
            attributes: $attributes,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'name' => $this->name,
            'gender' => $this->gender?->value,
            'birthplace' => $this->birthplace,
            'birthdate' => $this->birthdate,
            'religion' => $this->religion,
            'nuptk' => $this->nuptk,
            'nip' => $this->nip,
            'nik' => $this->nik,
            'type_id' => $this->type_id,
            'type' => $this->type,
            'position' => $this->position,
            'employment_status' => $this->employment_status,
            'phone' => $this->phone,
            'email' => $this->email,
            'active' => $this->active,
            'synced' => $this->synced,
            'attributes' => $this->attributes === [] ? null : $this->attributes,
        ];
    }
}
