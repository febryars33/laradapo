<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Exceptions\LaradapoException;

final readonly class Client implements Transport
{
    public function __construct(
        private Factory $http,
        private string $host,
        private string $token,
        private string $npsn,
        private int $timeout = 30,
    ) {}

    /**
     * Send a GET request to a Dapodik endpoint.
     *
     * @param  array<string, scalar|null>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        $this->validate();

        $endpoint = '/'.ltrim($path, '/');
        $params = array_merge(['npsn' => $this->npsn], $query);

        try {
            $response = $this->http
                ->baseUrl(rtrim($this->host, '/'))
                ->withToken($this->token)
                ->acceptJson()
                ->timeout($this->timeout)
                ->get($endpoint, $params);
        } catch (ConnectionException $exception) {
            throw LaradapoException::failed($endpoint, 0, $exception->getMessage());
        }

        if ($response->failed()) {
            throw LaradapoException::failed($endpoint, $response->status(), $response->body());
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw LaradapoException::invalid($endpoint, 'Response body must decode to a JSON object.');
        }

        /** @var array<string, mixed> $payload */
        return $payload;
    }

    private function validate(): void
    {
        if (trim($this->host) === '') {
            throw LaradapoException::missing('host');
        }

        if (trim($this->token) === '') {
            throw LaradapoException::missing('token');
        }

        if (trim($this->npsn) === '') {
            throw LaradapoException::missing('npsn');
        }
    }
}
