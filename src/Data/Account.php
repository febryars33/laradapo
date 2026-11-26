<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Account
{
    /**
     * Account UUID from Dapodik (pengguna_id).
     */
    public string $id;

    /**
     * School UUID (sekolah_id).
     */
    public ?string $schoolId;

    /**
     * Staff UUID (ptk_id).
     */
    public ?string $staffId;

    /**
     * Student UUID (peserta_didik_id).
     */
    public ?string $studentId;

    /**
     * Account owner full name.
     */
    public string $name;

    /**
     * Username / email from Dapodik.
     */
    public ?string $email;

    /**
     * Role label from Dapodik (peran_id_str).
     */
    public ?string $role;

    /**
     * Normalized mobile phone (+628...).
     */
    public ?string $phone;

    /**
     * Address text.
     */
    public ?string $address;

    /**
     * Sync status to Dapodik server.
     */
    public bool $synced;

    /**
     * Additional account attributes such as landline phone.
     *
     * @var array<string, mixed>|null
     */
    public ?array $attributes;

    /**
     * Create a new Account DTO instance.
     *
     * @param  array<string, mixed>|null  $attributes
     */
    public function __construct(
        string $id,
        ?string $schoolId,
        ?string $staffId,
        ?string $studentId,
        string $name,
        ?string $email,
        ?string $role,
        ?string $phone,
        ?string $address,
        bool $synced,
        ?array $attributes = null,
    ) {
        $this->id = $id;
        $this->schoolId = $schoolId;
        $this->staffId = $staffId;
        $this->studentId = $studentId;
        $this->name = $name;
        $this->email = $email;
        $this->role = $role;
        $this->phone = $phone;
        $this->address = $address;
        $this->synced = $synced;
        $this->attributes = $attributes;
    }

    /**
     * Build an Account DTO from a raw getPengguna row.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $id = Normalize::text($row['pengguna_id'] ?? null);
        $email = Normalize::lower($row['username'] ?? null);
        $name = Normalize::upper($row['nama'] ?? null) ?? ($email !== null ? Normalize::upper($email) : null);

        if ($id === null || $name === null) {
            return null;
        }

        $mobile = Normalize::mobilePhone($row['no_hp'] ?? null)
            ?? Normalize::mobilePhone($row['no_telepon'] ?? null);
        $landline = Normalize::text($row['no_telepon'] ?? null);

        $attributes = array_filter([
            'landline' => $landline,
        ], static fn (mixed $value): bool => $value !== null);

        return new self(
            id: $id,
            schoolId: Normalize::text($row['sekolah_id'] ?? null),
            staffId: Normalize::text($row['ptk_id'] ?? null),
            studentId: Normalize::text($row['peserta_didik_id'] ?? null),
            name: $name,
            email: $email,
            role: Normalize::text($row['peran_id_str'] ?? null),
            phone: $mobile,
            address: Normalize::text($row['alamat'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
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
            'school_id' => $this->schoolId,
            'staff_id' => $this->staffId,
            'student_id' => $this->studentId,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'phone' => $this->phone,
            'address' => $this->address,
            'synced' => $this->synced,
            'attributes' => $this->attributes,
        ];
    }
}
