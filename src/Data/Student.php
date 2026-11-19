<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Enums\Gender;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Student
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $uuid,
        public ?string $registration,
        public ?string $classroom,
        public ?string $member,
        public string $name,
        public ?string $nisn,
        public ?string $nipd,
        public ?string $nik,
        public ?Gender $gender,
        public ?string $birthplace,
        public ?string $birthdate,
        public ?string $religion,
        public ?string $address,
        public ?string $phone,
        public ?string $email,
        public ?string $father,
        public ?string $mother,
        public ?string $guardian,
        public ?int $grade,
        public ?string $semester,
        public ?string $enrolled,
        public ?string $origin,
        public bool $synced,
        public array $attributes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): self
    {
        $uuid = Normalize::text($row['peserta_didik_id'] ?? null) ?? '';

        $occupation = array_filter([
            'father' => Normalize::text($row['pekerjaan_ayah_id_str'] ?? null),
            'mother' => Normalize::text($row['pekerjaan_ibu_id_str'] ?? null),
            'guardian' => Normalize::text($row['pekerjaan_wali_id_str'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);

        $codes = array_filter([
            'admission' => Normalize::text($row['jenis_pendaftaran_id'] ?? null),
            'religion' => Normalize::text($row['agama_id'] ?? null),
            'curriculum' => Normalize::text($row['kurikulum_id'] ?? null),
            'father' => Normalize::text($row['pekerjaan_ayah_id'] ?? null),
            'mother' => Normalize::text($row['pekerjaan_ibu_id'] ?? null),
            'guardian' => Normalize::text($row['pekerjaan_wali_id'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);

        $attributes = array_filter([
            'admission' => Normalize::text($row['jenis_pendaftaran_id_str'] ?? null),
            'landline' => Normalize::text($row['nomor_telepon_rumah'] ?? null),
            'height' => Normalize::int($row['tinggi_badan'] ?? null),
            'weight' => Normalize::int($row['berat_badan'] ?? null),
            'order' => Normalize::int($row['anak_keberapa'] ?? null),
            'curriculum' => Normalize::text($row['kurikulum_id_str'] ?? null),
            'disability' => Normalize::text($row['kebutuhan_khusus'] ?? null),
            'occupation' => $occupation === [] ? null : $occupation,
            'codes' => $codes === [] ? null : $codes,
        ], static fn (mixed $v): bool => $v !== null);

        return new self(
            uuid: $uuid,
            registration: Normalize::text($row['registrasi_id'] ?? null),
            classroom: Normalize::text($row['rombongan_belajar_id'] ?? null),
            member: Normalize::text($row['anggota_rombel_id'] ?? null),
            name: Normalize::upper($row['nama'] ?? null) ?? $uuid,
            nisn: Normalize::text($row['nisn'] ?? null),
            nipd: Normalize::text($row['nipd'] ?? null),
            nik: Normalize::text($row['nik'] ?? null),
            gender: Gender::fromDapodik(Normalize::text($row['jenis_kelamin'] ?? null)),
            birthplace: Normalize::upper($row['tempat_lahir'] ?? null),
            birthdate: Normalize::text($row['tanggal_lahir'] ?? null),
            religion: Normalize::text($row['agama_id_str'] ?? null),
            address: Normalize::text($row['alamat_jalan'] ?? null),
            phone: Normalize::text($row['nomor_telepon_seluler'] ?? null),
            email: Normalize::lower($row['email'] ?? null),
            father: Normalize::upper($row['nama_ayah'] ?? null),
            mother: Normalize::upper($row['nama_ibu'] ?? null),
            guardian: Normalize::upper($row['nama_wali'] ?? null),
            grade: Normalize::int($row['tingkat_pendidikan_id'] ?? null),
            semester: Normalize::text($row['semester_id'] ?? null),
            enrolled: Normalize::text($row['tanggal_masuk_sekolah'] ?? null),
            origin: Normalize::upper($row['sekolah_asal'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
            attributes: $attributes,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'uuid' => $this->uuid,
            'registration' => $this->registration,
            'classroom' => $this->classroom,
            'member' => $this->member,
            'name' => $this->name,
            'nisn' => $this->nisn,
            'nipd' => $this->nipd,
            'nik' => $this->nik,
            'gender' => $this->gender?->value,
            'birthplace' => $this->birthplace,
            'birthdate' => $this->birthdate,
            'religion' => $this->religion,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'father' => $this->father,
            'mother' => $this->mother,
            'guardian' => $this->guardian,
            'grade' => $this->grade,
            'semester' => $this->semester,
            'enrolled' => $this->enrolled,
            'origin' => $this->origin,
            'synced' => $this->synced,
            'attributes' => $this->attributes === [] ? null : $this->attributes,
        ];
    }
}
