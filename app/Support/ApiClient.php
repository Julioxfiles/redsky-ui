<?php
declare(strict_types=1);

namespace App\Support;

use JsonException;
use RuntimeException;
use InvalidArgumentException;
use App\Support\ApiResponse;

/**
 * HTTP client for communicating with external APIs.
 *
 * Designed for redsky-ui to consume redsky-api and other HTTP services.
 * Uses PHP cURL directly and has no third-party dependencies.
 *
 * Features:
 * - GET, POST, PUT, PATCH, DELETE, HEAD and arbitrary HTTP methods.
 * - JSON, URL-encoded form, multipart and raw request bodies.
 * - Query parameters and custom headers.
 * - Bearer-token and Basic authentication.
 * - Configurable timeouts, TLS verification and redirects.
 * - Retry handling for transient transport errors and selected HTTP statuses.
 * - Response status, headers, body and JSON access through ApiResponse.
 * - Laravel-inspired immutable configuration methods.
 *
 * @package App\Support
 */
class ApiClient
{
    private string $baseUrl;

    private int $timeout;

    private int $connectTimeout;

    /**
     * @var array<string, string>
     */
    private array $defaultHeaders = [
        'Accept' => 'application/json',
    ];

    /**
     * @var array<string, mixed>
     */
    private array $defaultOptions = [
        'verify' => true,
        'allow_redirects' => false,
        'max_redirects' => 5,
        'retry' => 0,
        'retry_delay_ms' => 200,
        'retry_statuses' => [408, 425, 429, 500, 502, 503, 504],
        'user_agent' => 'RedSky-ApiClient/1.0',
    ];

    /**
     * Create a new API client.
     *
     * @param string $baseUrl Base URL of the API, without a trailing slash.
     * @param int $timeout Total request timeout in seconds.
     * @param int|null $connectTimeout Connection timeout in seconds.
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        string $baseUrl,
        int $timeout = 10,
        ?int $connectTimeout = null
    ) {
        $baseUrl = rtrim(trim($baseUrl), '/');

        if (
            $baseUrl === ''
            || filter_var($baseUrl, FILTER_VALIDATE_URL) === false
        ) {
            throw new InvalidArgumentException(
                'A valid API base URL is required.'
            );
        }

        $scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));

        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException(
                'The API base URL must use HTTP or HTTPS.'
            );
        }

        if ($timeout <= 0) {
            throw new InvalidArgumentException(
                'The request timeout must be greater than zero.'
            );
        }

        $connectTimeout ??= min($timeout, 5);

        if ($connectTimeout <= 0) {
            throw new InvalidArgumentException(
                'The connection timeout must be greater than zero.'
            );
        }

        $this->baseUrl = $baseUrl;
        $this->timeout = $timeout;
        $this->connectTimeout = min($connectTimeout, $timeout);
    }

    /**
     * Return a new client with additional default headers.
     *
     * This method is immutable: it does not modify the shared client instance.
     *
     * @param array<string, string> $headers
     */
    public function withHeaders(array $headers): static
    {
        $client = clone $this;
        $client->defaultHeaders = array_merge(
            $client->defaultHeaders,
            $this->normalizeHeaders($headers)
        );

        return $client;
    }

    /**
     * Return a new client configured with a bearer token.
     */
    public function withToken(string $token, string $type = 'Bearer'): static
    {
        $token = trim($token);
        $type = trim($type);

        if ($token === '' || $type === '') {
            throw new InvalidArgumentException(
                'A non-empty token and token type are required.'
            );
        }

        return $this->withHeaders([
            'Authorization' => $type . ' ' . $token,
        ]);
    }

    /**
     * Return a new client configured for HTTP Basic authentication.
     */
    public function withBasicAuth(string $username, string $password): static
    {
        $client = clone $this;
        $client->defaultOptions['auth'] = [$username, $password];

        return $client;
    }

    /**
     * Return a new client with additional default request options.
     *
     * Supported options include verify, allow_redirects, max_redirects,
     * retry, retry_delay_ms, retry_statuses and user_agent.
     *
     * @param array<string, mixed> $options
     */
    public function withOptions(array $options): static
    {
        $client = clone $this;
        $client->defaultOptions = array_replace(
            $client->defaultOptions,
            $options
        );

        return $client;
    }

    /**
     * Send a GET request.
     *
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    public function get(
        string $uri,
        array $query = [],
        array $headers = []
    ): ApiResponse {
        return $this->request('GET', $uri, [
            'query' => $query,
            'headers' => $headers,
        ]);
    }

    /**
     * Send a POST request with a JSON body by default.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function post(
        string $uri,
        array $data = [],
        array $headers = []
    ): ApiResponse {
        return $this->request('POST', $uri, [
            'json' => $data,
            'headers' => $headers,
        ]);
    }

    /**
     * Send a PUT request with a JSON body by default.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function put(
        string $uri,
        array $data = [],
        array $headers = []
    ): ApiResponse {
        return $this->request('PUT', $uri, [
            'json' => $data,
            'headers' => $headers,
        ]);
    }

    /**
     * Send a PATCH request with a JSON body by default.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function patch(
        string $uri,
        array $data = [],
        array $headers = []
    ): ApiResponse {
        return $this->request('PATCH', $uri, [
            'json' => $data,
            'headers' => $headers,
        ]);
    }

    /**
     * Send a DELETE request.
     *
     * DELETE requests may include a JSON body when $data is not empty.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function delete(
        string $uri,
        array $data = [],
        array $headers = []
    ): ApiResponse {
        $options = ['headers' => $headers];

        if ($data !== []) {
            $options['json'] = $data;
        }

        return $this->request('DELETE', $uri, $options);
    }

    /**
     * Send a HEAD request.
     *
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    public function head(
        string $uri,
        array $query = [],
        array $headers = []
    ): ApiResponse {
        return $this->request('HEAD', $uri, [
            'query' => $query,
            'headers' => $headers,
        ]);
    }

    /**
     * Send an HTTP request.
     *
     * Options:
     * - query: Query-string parameters.
     * - headers: Request headers.
     * - json: Data encoded as JSON.
     * - form_params: URL-encoded form data.
     * - multipart: Multipart fields; file fields may use CURLFile.
     * - body: Raw string or stream body.
     * - timeout / connect_timeout: Per-request timeout overrides.
     * - verify: Enable or disable TLS certificate verification.
     * - allow_redirects / max_redirects: Redirect handling.
     * - auth: [username, password] for Basic authentication.
     * - retry / retry_delay_ms / retry_statuses: Retry policy.
     *
     * Only one of json, form_params, multipart or body may be supplied.
     *
     * @param array<string, mixed> $options
     *
     * @throws RuntimeException
     */
    public function request(
        string $method,
        string $uri,
        array $options = []
    ): ApiResponse {
        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'The PHP cURL extension is not enabled.'
            );
        }

        $method = strtoupper(trim($method));

        if (!preg_match('/^[A-Z]+$/', $method)) {
            throw new InvalidArgumentException(
                'Invalid HTTP method.'
            );
        }

        $url = $this->buildUrl($uri);

        $options = array_replace($this->defaultOptions, $options);

        $query = $options['query'] ?? [];

        if (!is_array($query)) {
            throw new InvalidArgumentException(
                'The query option must be an array.'
            );
        }

        if ($query !== []) {
            $queryString = http_build_query(
                $query,
                '',
                '&',
                PHP_QUERY_RFC3986
            );

            if ($queryString !== '') {
                $url .= (str_contains($url, '?') ? '&' : '?')
                    . $queryString;
            }
        }

        $headers = array_merge(
            $this->defaultHeaders,
            $this->normalizeHeaders($options['headers'] ?? [])
        );

        $bodyOptions = ['json', 'form_params', 'multipart', 'body'];
        $providedBodyOptions = [];

        foreach ($bodyOptions as $bodyOption) {
            if (array_key_exists($bodyOption, $options)) {
                $providedBodyOptions[] = $bodyOption;
            }
        }

        if (count($providedBodyOptions) > 1) {
            throw new InvalidArgumentException(
                'Use only one request body option: json, form_params, multipart or body.'
            );
        }

        $requestBody = null;

        if (isset($options['json'])) {
            try {
                $requestBody = json_encode(
                    $options['json'],
                    JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                );
            } catch (JsonException $exception) {
                throw new RuntimeException(
                    'Unable to encode the request JSON.',
                    previous: $exception
                );
            }

            $headers = $this->setHeaderIfMissing(
                $headers,
                'Content-Type',
                'application/json'
            );
        } elseif (isset($options['form_params'])) {
            if (!is_array($options['form_params'])) {
                throw new InvalidArgumentException(
                    'The form_params option must be an array.'
                );
            }

            $requestBody = http_build_query(
                $options['form_params'],
                '',
                '&',
                PHP_QUERY_RFC3986
            );

            $headers = $this->setHeaderIfMissing(
                $headers,
                'Content-Type',
                'application/x-www-form-urlencoded'
            );
        } elseif (isset($options['multipart'])) {
            if (!is_array($options['multipart'])) {
                throw new InvalidArgumentException(
                    'The multipart option must be an array.'
                );
            }

            $requestBody = $this->prepareMultipart($options['multipart']);

            // cURL must generate the multipart boundary itself.
            $headers = $this->removeHeader($headers, 'Content-Type');
        } elseif (array_key_exists('body', $options)) {
            $requestBody = $options['body'];

            if (
                !is_string($requestBody)
                && !is_resource($requestBody)
            ) {
                throw new InvalidArgumentException(
                    'The body option must be a string or stream resource.'
                );
            }
        }

        $timeout = (int) ($options['timeout'] ?? $this->timeout);
        $connectTimeout = (int) (
            $options['connect_timeout'] ?? $this->connectTimeout
        );

        if ($timeout <= 0 || $connectTimeout <= 0) {
            throw new InvalidArgumentException(
                'Request timeouts must be greater than zero.'
            );
        }

        $retryCount = max(0, (int) ($options['retry'] ?? 0));
        $retryDelay = max(0, (int) ($options['retry_delay_ms'] ?? 200));
        $retryStatuses = $options['retry_statuses'] ?? [];

        if (!is_array($retryStatuses)) {
            throw new InvalidArgumentException(
                'The retry_statuses option must be an array.'
            );
        }

        $attempt = 0;

        do {
            $result = $this->execute(
                $method,
                $url,
                $headers,
                $requestBody,
                $options,
                $timeout,
                $connectTimeout
            );

            $shouldRetry = $attempt < $retryCount
                && (
                    $result['curl_error'] !== null
                    || in_array($result['status'], $retryStatuses, true)
                );

            if (!$shouldRetry) {
                break;
            }

            $attempt++;

            if ($retryDelay > 0) {
                usleep($retryDelay * 1000);
            }
        } while (true);

        if ($result['curl_error'] !== null) {
            throw new RuntimeException(
                sprintf(
                    'API request failed (cURL error %d): %s',
                    $result['curl_errno'],
                    $result['curl_error']
                )
            );
        }

        return new ApiResponse(
            status: $result['status'],
            headers: $result['headers'],
            body: $result['body'],
            effectiveUrl: $result['effective_url'],
            totalTime: $result['total_time']
        );
    }

    /**
     * Execute one cURL attempt.
     *
     * @param array<string, string> $headers
     * @param mixed $requestBody
     * @param array<string, mixed> $options
     *
     * @return array{
     *     status:int,
     *     headers:array<string, array<int, string>>,
     *     body:string,
     *     effective_url:string,
     *     total_time:float,
     *     curl_error:?string,
     *     curl_errno:int
     * }
     */
    private function execute(
        string $method,
        string $url,
        array $headers,
        mixed $requestBody,
        array $options,
        int $timeout,
        int $connectTimeout
    ): array {
        $curl = curl_init($url);

        if ($curl === false) {
            throw new RuntimeException(
                'Unable to initialize cURL.'
            );
        }

        $responseHeaders = [];

        $curlHeaders = [];

        foreach ($headers as $name => $value) {
            $curlHeaders[] = $name . ': ' . $value;
        }

        $verify = (bool) ($options['verify'] ?? true);

        $curlOptions = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => $verify,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            CURLOPT_HEADERFUNCTION => static function (
                $handle,
                string $line
            ) use (&$responseHeaders): int {
                $length = strlen($line);
                $trimmed = trim($line);

                // A new HTTP status line starts a new header block.
                if (
                    $trimmed !== ''
                    && preg_match('/^HTTP\/\S+\s+\d+/', $trimmed)
                ) {
                    $responseHeaders = [];
                    return $length;
                }

                if ($trimmed === '' || !str_contains($trimmed, ':')) {
                    return $length;
                }

                [$name, $value] = explode(':', $trimmed, 2);
                $name = strtolower(trim($name));
                $value = trim($value);

                $responseHeaders[$name][] = $value;

                return $length;
            },
        ];

        if (($options['allow_redirects'] ?? false) === true) {
            $curlOptions[CURLOPT_FOLLOWLOCATION] = true;
            $curlOptions[CURLOPT_MAXREDIRS] = max(
                0,
                (int) ($options['max_redirects'] ?? 5)
            );
        } else {
            $curlOptions[CURLOPT_FOLLOWLOCATION] = false;
        }

        $userAgent = $options['user_agent'] ?? null;

        if (is_string($userAgent) && $userAgent !== '') {
            $curlOptions[CURLOPT_USERAGENT] = $userAgent;
        }

        if (isset($options['auth'])) {
            if (
                !is_array($options['auth'])
                || count($options['auth']) !== 2
            ) {
                curl_close($curl);

                throw new InvalidArgumentException(
                    'The auth option must contain a username and password.'
                );
            }

            $curlOptions[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
            $curlOptions[CURLOPT_USERPWD] = $options['auth'][0]
                . ':'
                . $options['auth'][1];
        }

        if ($requestBody !== null && $method !== 'GET' && $method !== 'HEAD') {
            $curlOptions[CURLOPT_POSTFIELDS] = $requestBody;
        }

        if ($method === 'HEAD') {
            $curlOptions[CURLOPT_NOBODY] = true;
        }

        curl_setopt_array($curl, $curlOptions);

        $body = curl_exec($curl);
        $curlError = null;
        $curlErrno = 0;

        if ($body === false) {
            $curlError = curl_error($curl);
            $curlErrno = curl_errno($curl);
            $body = '';
        }

        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $effectiveUrl = (string) curl_getinfo(
            $curl,
            CURLINFO_EFFECTIVE_URL
        );
        $totalTime = (float) curl_getinfo($curl, CURLINFO_TOTAL_TIME);

        curl_close($curl);

        return [
            'status' => $status,
            'headers' => $responseHeaders,
            'body' => (string) $body,
            'effective_url' => $effectiveUrl,
            'total_time' => $totalTime,
            'curl_error' => $curlError,
            'curl_errno' => $curlErrno,
        ];
    }

    /**
     * Build a URL from the configured base URL and endpoint.
     */
    private function buildUrl(string $uri): string
    {
        $uri = trim($uri);

        if ($uri === '') {
            return $this->baseUrl;
        }

        if (preg_match('#^https?://#i', $uri)) {
            throw new InvalidArgumentException(
                'Absolute URLs are not accepted. Use an endpoint relative to the API base URL.'
            );
        }

        return $this->baseUrl . '/' . ltrim($uri, '/');
    }

    /**
     * Normalize and validate HTTP headers.
     *
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $name => $value) {
            if (
                !is_string($name)
                || trim($name) === ''
                || !is_string($value)
                || str_contains($name, "\r")
                || str_contains($name, "\n")
                || str_contains($value, "\r")
                || str_contains($value, "\n")
            ) {
                throw new InvalidArgumentException(
                    'HTTP header names and values must be valid strings.'
                );
            }

            $normalized[trim($name)] = trim($value);
        }

        return $normalized;
    }

    /**
     * Add a header only when it does not already exist.
     *
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private function setHeaderIfMissing(
        array $headers,
        string $name,
        string $value
    ): array {
        foreach (array_keys($headers) as $existingName) {
            if (strcasecmp($existingName, $name) === 0) {
                return $headers;
            }
        }

        $headers[$name] = $value;

        return $headers;
    }

    /**
     * Remove a header without regard to its casing.
     *
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private function removeHeader(array $headers, string $name): array
    {
        foreach (array_keys($headers) as $existingName) {
            if (strcasecmp($existingName, $name) === 0) {
                unset($headers[$existingName]);
            }
        }

        return $headers;
    }

    /**
     * Prepare multipart form fields.
     *
     * File fields should be supplied as CURLFile instances.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function prepareMultipart(array $fields): array
    {
        foreach ($fields as $name => $value) {
            if (!is_string($name)) {
                throw new InvalidArgumentException(
                    'Multipart field names must be strings.'
                );
            }

            if (
                !is_string($value)
                && !is_int($value)
                && !is_float($value)
                && !is_bool($value)
                && !$value instanceof \CURLFile
            ) {
                throw new InvalidArgumentException(
                    "Unsupported multipart value for field '{$name}'. Use a scalar or CURLFile."
                );
            }

            if (is_bool($value)) {
                $fields[$name] = $value ? '1' : '0';
            }
        }

        return $fields;
    }
}


