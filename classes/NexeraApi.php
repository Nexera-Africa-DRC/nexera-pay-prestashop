<?php
/**
 * NexeraApi - HTTP client wrapper for Nexera Pay REST API.
 *
 * Handles:
 *  - 3-layer HMAC signing (X-Nexera-Key, X-Nexera-Signature, X-Nexera-Timestamp).
 *  - Request signing over "{ts}.{body}" (HMAC-SHA256, hex).
 *  - Basic retry on transient network errors (429, 5xx).
 *  - RFC 7807 (application/problem+json) error mapping.
 *  - Webhook signature verification.
 *
 * Docs: https://docs.nexera.africa/authentication
 *
 * NOTE: The official Nexera PHP SDK (`composer require nexera/pay`) is preferred
 * when Composer autoloading is available. This class is the framework-agnostic
 * fallback used inside PrestaShop where SDK autoload may not always be loaded.
 *
 * TODO(auth): Confirm whether the API requires additional headers beyond the
 * three-layer HMAC (e.g. X-Nexera-Idempotency-Key, X-Nexera-Version). Current
 * implementation only sends the documented three. Adjust once the official spec
 * clarifies.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class NexeraApi
{
    public const BASE_URL_LIVE = 'https://pay.nexera.africa';
    public const BASE_URL_TEST = 'https://pay.nexera.africa'; // TODO(auth): confirm sandbox base URL
    public const API_VERSION = 'v1';
    public const USER_AGENT = 'NexeraPay-PrestaShop/1.0.0';

    /** @var string */
    private $apiKey;

    /** @var string */
    private $apiSecret;

    /** @var string */
    private $baseUrl;

    /** @var int seconds */
    private $timeout = 30;

    /** @var int */
    private $maxRetries = 2;

    public function __construct(string $apiKey, string $apiSecret, string $mode = 'live')
    {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->baseUrl = ($mode === 'test') ? self::BASE_URL_TEST : self::BASE_URL_LIVE;
    }

    /**
     * Create a payment intent.
     *
     * @param array $payload {
     *   amount: int (cents/centimes),
     *   currency: 'USD'|'CDF',
     *   method: 'mobile_money'|'card',
     *   phone?: string (E.164, required if method=mobile_money),
     *   reference: string,
     *   description?: string,
     *   metadata?: array,
     *   success_url: string,
     *   cancel_url: string,
     *   webhook_url: string
     * }
     * @return array Decoded response body.
     * @throws NexeraApiException
     */
    public function createPayment(array $payload): array
    {
        return $this->request('POST', '/' . self::API_VERSION . '/payments', $payload);
    }

    /**
     * Retrieve a payment by ID.
     *
     * @throws NexeraApiException
     */
    public function getPayment(string $paymentId): array
    {
        return $this->request('GET', '/' . self::API_VERSION . '/payments/' . rawurlencode($paymentId));
    }

    /**
     * Verify webhook signature.
     *
     * Header format: `X-Nexera-Signature: t=<ts>,v1=<hex hmac sha256 of "ts.body">`
     *
     * @param string $rawBody     Raw request body.
     * @param string $signatureHeader Value of X-Nexera-Signature header.
     * @param string $webhookSecret Configured shared secret.
     * @param int    $toleranceSeconds Reject signatures older than this (default 300).
     * @return bool
     */
    public static function verifyWebhookSignature(
        string $rawBody,
        string $signatureHeader,
        string $webhookSecret,
        int $toleranceSeconds = 300
    ): bool {
        if ($signatureHeader === '' || $webhookSecret === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $chunk) {
            $chunk = trim($chunk);
            if (strpos($chunk, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $chunk, 2);
            $parts[trim($k)] = trim($v);
        }

        if (!isset($parts['t'], $parts['v1'])) {
            return false;
        }

        $ts = (int) $parts['t'];
        if ($ts <= 0) {
            return false;
        }

        // Replay window
        if (abs(time() - $ts) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', $ts . '.' . $rawBody, $webhookSecret);

        return hash_equals($expected, $parts['v1']);
    }

    /**
     * Perform a signed HTTP request.
     *
     * @throws NexeraApiException
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl . $path;
        $bodyStr = ($body !== null) ? json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
        if ($bodyStr === false) {
            throw new NexeraApiException('Failed to encode request body as JSON.', 0, 'json_encode_error');
        }

        $ts = (string) time();
        $signature = hash_hmac('sha256', $ts . '.' . $bodyStr, $this->apiSecret);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: ' . self::USER_AGENT,
            'X-Nexera-Key: ' . $this->apiKey,
            'X-Nexera-Timestamp: ' . $ts,
            'X-Nexera-Signature: ' . $signature,
        ];

        $attempt = 0;
        $lastError = null;

        while ($attempt <= $this->maxRetries) {
            $attempt++;

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyStr);
            }

            $rawResponse = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            // Network / transport error -> retry
            if ($rawResponse === false || $httpCode === 0) {
                $lastError = $curlErr ?: 'network_error';
                if ($attempt <= $this->maxRetries) {
                    usleep(300000 * $attempt); // linear backoff 0.3s, 0.6s
                    continue;
                }
                throw new NexeraApiException(
                    'Network error contacting Nexera Pay: ' . $lastError,
                    0,
                    'network_error'
                );
            }

            // Retry on 429 / 5xx
            if ($httpCode === 429 || ($httpCode >= 500 && $httpCode < 600)) {
                $lastError = "HTTP $httpCode";
                if ($attempt <= $this->maxRetries) {
                    usleep(500000 * $attempt);
                    continue;
                }
            }

            $decoded = json_decode($rawResponse, true);
            if (!is_array($decoded)) {
                $decoded = ['raw' => $rawResponse];
            }

            if ($httpCode >= 200 && $httpCode < 300) {
                return $decoded;
            }

            // RFC 7807 error mapping
            $title = (string) ($decoded['title'] ?? 'Nexera API error');
            $detail = (string) ($decoded['detail'] ?? '');
            $code = (string) ($decoded['code'] ?? ('http_' . $httpCode));
            throw new NexeraApiException(
                trim($title . ($detail ? ' - ' . $detail : '')),
                $httpCode,
                $code,
                $decoded
            );
        }

        throw new NexeraApiException(
            'Nexera Pay request failed after retries: ' . (string) $lastError,
            0,
            'exhausted_retries'
        );
    }
}

class NexeraApiException extends Exception
{
    /** @var string */
    private $errorCode;

    /** @var array */
    private $payload;

    public function __construct(string $message, int $httpCode = 0, string $errorCode = 'unknown', array $payload = [])
    {
        parent::__construct($message, $httpCode);
        $this->errorCode = $errorCode;
        $this->payload = $payload;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }
}
