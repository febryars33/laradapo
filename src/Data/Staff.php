<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Staff
{
    /**
     * @param  list<string>  $roles
     * @param  list<Account>  $accounts
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $uuid,
        public ?string $institution,
        public string $name,
        public ?string $email,
        public ?string $phone,
        public ?string $address,
        public array $roles,
        public bool $synced,
        public array $accounts = [],
        public array $attributes = [],
    ) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public static function fromRows(string $uuid, array $rows): self
    {
        $institution = null;
        $name = null;
        $email = null;
        $phone = null;
        $address = null;
        $synced = false;
        $roles = [];
        $accounts = [];
        $extras = [];

        foreach ($rows as $row) {
            $account = Account::fromArray($row);

            if ($account->uuid !== '') {
                $accounts[$account->uuid] = $account;
            }

            $role = $account->role;
            if ($role !== null && ! in_array($role, $roles, true)) {
                $roles[] = $role;
            }

            $institution ??= $account->institution;

            $candidateName = Normalize::upper($row['nama'] ?? null);
            if ($candidateName !== null && ($name === null || $role === 'PTK')) {
                $name = $candidateName;
            }

            if ($account->email !== null && ($email === null || $role === 'PTK')) {
                $email = $account->email;
            }

            $candidatePhone = Normalize::text($row['no_hp'] ?? null) ?? Normalize::text($row['no_telepon'] ?? null);
            if ($candidatePhone !== null && ($phone === null || $role === 'PTK')) {
                $phone = $candidatePhone;
            }

            $candidateAddress = Normalize::text($row['alamat'] ?? null);
            if ($candidateAddress !== null && ($address === null || $role === 'PTK')) {
                $address = $candidateAddress;
            }

            $synced = $synced || $account->synced;

            $landline = Normalize::text($row['no_telepon'] ?? null);
            if ($landline !== null) {
                $extras['landline'] = $landline;
            }
        }

        return new self(
            uuid: $uuid,
            institution: $institution,
            name: $name ?? ($email !== null ? mb_strtoupper($email, 'UTF-8') : $uuid),
            email: $email,
            phone: $phone,
            address: $address,
            roles: $roles,
            synced: $synced,
            accounts: array_values($accounts),
            attributes: $extras,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'uuid' => $this->uuid,
            'institution' => $this->institution,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'roles' => $this->roles,
            'synced' => $this->synced,
            'attributes' => $this->attributes === [] ? null : $this->attributes,
        ];
    }
}
