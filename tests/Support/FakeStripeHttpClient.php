<?php

namespace Tests\Support;

use Closure;
use RuntimeException;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

/**
 * Replaces the Stripe SDK's HTTP transport so tests never reach the Stripe API.
 *
 * Every StripeClient (including Cashier's) sends its requests through ApiRequestor's static HTTP client, so
 * installing this fake covers them all. A request without a registered response fails the test, like
 * Http::preventStrayRequests(). Call uninstall() after each test, because the client is static.
 */
final class FakeStripeHttpClient implements ClientInterface
{
    /** @var array<string, array{body: array<string, mixed>|Closure(array<string, mixed>): array<string, mixed>, status: int}> */
    private array $responses = [];

    /** @var list<array{method: string, path: string, params: array<string, mixed>}> */
    private array $requests = [];

    public static function install(): self
    {
        $client = new self;
        ApiRequestor::setHttpClient($client);

        return $client;
    }

    public static function uninstall(): void
    {
        ApiRequestor::setHttpClient(null);
    }

    /**
     * @param  array<string, mixed>|Closure(array<string, mixed>): array<string, mixed>  $body  A closure receives the request parameters.
     */
    public function respond(string $method, string $path, array|Closure $body, int $status = 200): self
    {
        $this->responses[$this->key($method, $path)] = ['body' => $body, 'status' => $status];

        return $this;
    }

    /**
     * @return list<array<string, mixed>> The parameters of each request sent to the endpoint, in order.
     */
    public function requestsTo(string $method, string $path): array
    {
        return collect($this->requests)
            ->filter(fn (array $request): bool => $this->key($request['method'], $request['path']) === $this->key($method, $path))
            ->map(fn (array $request): array => $request['params'])
            ->values()
            ->all();
    }

    public function requestCount(): int
    {
        return count($this->requests);
    }

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        parse_str((string) parse_url($absUrl, PHP_URL_QUERY), $query);
        $params = [...$query, ...$params];

        $this->requests[] = ['method' => strtoupper($method), 'path' => $path, 'params' => $params];

        $response = $this->responses[$this->key($method, $path)]
            ?? throw new RuntimeException('Unexpected Stripe request ['.strtoupper($method).' '.$path.']');

        $body = $response['body'] instanceof Closure ? ($response['body'])($params) : $response['body'];

        return [json_encode($body, JSON_THROW_ON_ERROR), $response['status'], ['request-id' => 'req_fake']];
    }

    private function key(string $method, string $path): string
    {
        return strtoupper($method).' '.$path;
    }
}
