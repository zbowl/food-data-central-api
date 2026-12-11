<?php

namespace zbowl\FoodDataCentralApi\Api;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use zbowl\FoodDataCentralApi\Exceptions\FoodDataCentralException;
use zbowl\FoodDataCentralApi\Traits\Foods;
use zbowl\FoodDataCentralApi\Traits\Search;

class Client
{
    use Foods;
    use Search;

    public function __construct(
        public readonly string $baseUri = 'https://api.nal.usda.gov/fdc',
        public readonly string $apiVersion = 'v1',
        public readonly string $apiKey = 'DEMO_KEY',
        public readonly int $timeout = 10,
        public readonly ?int $retryTimes = null,
        public readonly ?int $retryMilliseconds = null,
    ) {}

    /**
     * Fetch the OpenAPI specification in JSON or YAML format.
     *
     * @return array<string, mixed>|string
     */
    public function getDocumentation(string $specification = 'json'): array|string
    {
        $endpoint = $specification === 'yaml' ? 'yaml-spec' : 'json-spec';
        $response = $this->send('get', $endpoint);

        return $specification === 'yaml' ? $response->body() : $this->decodeJson($response);
    }

    /**
     * Execute a GET request and return the decoded JSON array.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function getJson(string $endpoint, array $query = []): array
    {
        return $this->decodeJson($this->send('get', $endpoint, query: $query));
    }

    /**
     * Execute a POST request with a JSON payload and return the decoded JSON array.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function postJson(string $endpoint, array $payload = []): array
    {
        return $this->decodeJson($this->send('post', $endpoint, body: $payload));
    }

    /**
     * Send an HTTP request to FoodData Central using a fresh PendingRequest.
     *
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    protected function send(string $method, string $endpoint, array $query = [], ?array $body = null): Response
    {
        $request = $this->newRequest();
        $path = ltrim($endpoint, '/');

        try {
            $response = match (strtolower($method)) {
                'get' => $request->get($path, $query),
                'post' => $request->post($path, $body ?? []),
                default => throw new FoodDataCentralException("Unsupported HTTP method [{$method}]."),
            };
        } catch (ConnectionException|HttpClientException $e) {
            throw new FoodDataCentralException(
                message: 'FoodData Central request failed: '.$e->getMessage(),
                previous: $e,
            );
        }

        if ($response->failed()) {
            throw new FoodDataCentralException(
                message: "FoodData Central API returned HTTP {$response->status()}.",
                statusCode: $response->status(),
                responseBody: $response->body(),
            );
        }

        return $response;
    }

    protected function newRequest(): PendingRequest
    {
        $baseUrl = rtrim($this->baseUri, '/').'/'.trim($this->apiVersion, '/');

        $request = Http::baseUrl($baseUrl)
            ->acceptJson()
            ->withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])
            ->timeout($this->timeout);

        if ($this->retryTimes !== null && $this->retryMilliseconds !== null) {
            $request->retry($this->retryTimes, $this->retryMilliseconds, throw: false);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJson(Response $response): array
    {
        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }
}
