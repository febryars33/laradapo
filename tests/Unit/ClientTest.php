<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Snairbef\Laradapo\Client;
use Snairbef\Laradapo\Enums\Gender;
use Snairbef\Laradapo\Exceptions\LaradapoException;

it('validates required credentials before sending requests', function (string $host, string $token, string $npsn, string $missing): void {
    $client = new Client(new Factory, $host, $token, $npsn);

    expect(fn () => $client->get('/WebService/getSekolah'))
        ->toThrow(LaradapoException::class, "[{$missing}]");
})->with([
    'empty host' => ['', 'secret', '20219780', 'host'],
    'empty token' => ['https://dapodik.local', '', '20219780', 'token'],
    'empty npsn' => ['https://dapodik.local', 'secret', '', 'npsn'],
]);

it('attaches bearer token and npsn query automatically', function (): void {
    $http = new Factory;
    $http->fake([
        'https://dapodik.local/WebService/getSekolah*' => $http->response([
            'results' => 1,
            'rows' => ['nama' => 'SMAS PGRI 1 BANDUNG'],
        ], 200),
    ]);

    $client = new Client($http, 'https://dapodik.local/', 'my-token', '20219780');
    $result = $client->get('WebService/getSekolah');

    expect($result['results'])->toBe(1);

    $http->assertSent(function (Request $request): bool {
        return $request->hasHeader('Authorization', 'Bearer my-token')
            && $request->url() === 'https://dapodik.local/WebService/getSekolah?npsn=20219780';
    });
});

it('throws exception when dapodik returns http error', function (): void {
    $http = new Factory;
    $http->fake([
        '*' => $http->response('Unauthorized', 401),
    ]);

    $client = new Client($http, 'https://dapodik.local', 'bad-token', '20219780');

    expect(fn () => $client->get('/WebService/getSekolah'))
        ->toThrow(LaradapoException::class, 'HTTP status 401');
});

it('parses indonesian gender codes safely', function (): void {
    expect(Gender::parse('L'))->toBe(Gender::Male)
        ->and(Gender::parse('p'))->toBe(Gender::Female)
        ->and(Gender::parse(''))->toBeNull()
        ->and(Gender::parse(null))->toBeNull();
});
