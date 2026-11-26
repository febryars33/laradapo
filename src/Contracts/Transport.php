<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Contracts;

interface Transport
{
    /**
     * Send a GET request to a Dapodik endpoint.
     *
     * @param  array<string, scalar|null>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array;
}
