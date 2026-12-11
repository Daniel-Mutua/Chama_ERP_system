<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class DarajaClient
{
    private const PLACEHOLDER_VALUES = [
        '',
        'n/a',
        'na',
        'none',
        'null',
        'not set',
        'not-configured',
        'changeme',
        'your_shortcode',
        'your_passkey',
    ];

    public function accessToken(): string
    {
        $this->assertConfigured(['consumer_key', 'consumer_secret']);

        $cacheFile = $this->tokenCacheFile();
        $credentialFingerprint = $this->credentialFingerprint();

        if (is_file($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);

            if (
                is_array($cached)
                && !empty($cached['token'])
                && !empty($cached['expires_at'])
                && !empty($cached['credential_fingerprint'])
                && hash_equals((string) $cached['credential_fingerprint'], $credentialFingerprint)
                && (int) $cached['expires_at'] > time() + 30
            ) {
                return (string) $cached['token'];
            }
        }

        $response = $this->send(
            'GET',
            '/oauth/v1/generate?grant_type=client_credentials',
            null,
            false,
            [],
            (string) config('daraja.consumer_key'),
            (string) config('daraja.consumer_secret')
        );

        if (empty($response['access_token'])) {
            throw new RuntimeException('Daraja access token was not returned by the API.');
        }

        $payload = [
            'token' => $response['access_token'],
            'expires_at' => time() + (int) ($response['expires_in'] ?? 3599),
            'credential_fingerprint' => $credentialFingerprint,
        ];

        $cacheDir = dirname($cacheFile);

        if (!is_dir($cacheDir) && !mkdir($cacheDir, 0777, true) && !is_dir($cacheDir)) {
            throw new RuntimeException('Unable to create the Daraja token cache directory.');
        }

        file_put_contents($cacheFile, json_encode($payload));

        return (string) $response['access_token'];
    }

    public function initiateStkPush(array $payload): array
    {
        return $this->send('POST', '/mpesa/stkpush/v1/processrequest', $payload);
    }

    public function queryStkPush(array $payload): array
    {
        return $this->send('POST', '/mpesa/stkpushquery/v1/query', $payload);
    }

    public function registerC2BUrls(array $payload): array
    {
        return $this->send('POST', '/mpesa/c2b/v1/registerurl', $payload);
    }

    public function simulateC2B(array $payload): array
    {
        return $this->send('POST', '/mpesa/c2b/v1/simulate', $payload);
    }

    public function initiateB2C(array $payload): array
    {
        return $this->send('POST', '/mpesa/b2c/v1/paymentrequest', $payload);
    }

    public function queryTransactionStatus(array $payload): array
    {
        return $this->send('POST', '/mpesa/transactionstatus/v1/query', $payload);
    }

    public function requestReversal(array $payload): array
    {
        return $this->send('POST', '/mpesa/reversal/v1/request', $payload);
    }

    public function queryAccountBalance(array $payload): array
    {
        return $this->send('POST', '/mpesa/accountbalance/v1/query', $payload);
    }

    public function generateStkPassword(string $timestamp): string
    {
        $this->assertConfigured(['shortcode', 'passkey']);

        return base64_encode((string) config('daraja.shortcode') . (string) config('daraja.passkey') . $timestamp);
    }

    public function resolveSecurityCredential(): string
    {
        $credential = trim((string) config('daraja.security_credential', ''));

        if ($credential !== '') {
            return $credential;
        }

        $password = trim((string) config('daraja.initiator_password', ''));
        $certPath = trim((string) config('daraja.cert_path', ''));

        if ($password === '' || $certPath === '') {
            throw new RuntimeException('Daraja security credential is missing. Set DARAJA_SECURITY_CREDENTIAL or provide DARAJA_INITIATOR_PASSWORD and DARAJA_CERT_PATH.');
        }

        $resolvedCertPath = is_file($certPath) ? $certPath : base_path($certPath);

        if (!is_file($resolvedCertPath)) {
            throw new RuntimeException('Daraja certificate file was not found at ' . $resolvedCertPath . '.');
        }

        $certificate = (string) file_get_contents($resolvedCertPath);
        $publicKey = openssl_pkey_get_public($certificate);

        if ($publicKey === false) {
            throw new RuntimeException('Unable to load the Daraja public certificate.');
        }

        $encrypted = null;
        $result = openssl_public_encrypt($password, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING);

        if ($result === false || $encrypted === null) {
            throw new RuntimeException('Unable to generate the Daraja security credential.');
        }

        return base64_encode($encrypted);
    }

    private function send(
        string $method,
        string $path,
        ?array $payload = null,
        bool $useBearerToken = true,
        array $headers = [],
        ?string $basicUser = null,
        ?string $basicPassword = null
    ): array {
        if ($useBearerToken) {
            $headers[] = 'Authorization: Bearer ' . $this->accessToken();
        }

        $headers[] = 'Accept: application/json';

        $body = null;

        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $this->baseUrl() . $path,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }

        if ($basicUser !== null && $basicPassword !== null) {
            curl_setopt($curl, CURLOPT_USERPWD, $basicUser . ':' . $basicPassword);
        }

        $responseBody = curl_exec($curl);

        if ($responseBody === false) {
            $message = curl_error($curl);
            curl_close($curl);

            throw new RuntimeException('Daraja HTTP request failed: ' . $message);
        }

        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $decoded = json_decode($responseBody, true);
        $response = is_array($decoded) ? $decoded : ['raw' => $responseBody];
        $response['_http_status'] = $httpStatus;

        if ($httpStatus >= 400) {
            $message = (string) ($response['errorMessage'] ?? $response['ResponseDescription'] ?? $response['errorCode'] ?? 'Daraja request failed.');
            throw new RuntimeException($message . ' (HTTP ' . $httpStatus . ')');
        }

        return $response;
    }

    private function baseUrl(): string
    {
        $environment = strtolower((string) config('daraja.environment', 'sandbox'));

        return in_array($environment, ['production', 'live'], true)
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    private function tokenCacheFile(): string
    {
        $environment = strtolower((string) config('daraja.environment', 'sandbox'));
        $fingerprint = substr($this->credentialFingerprint(), 0, 12);

        return base_path('storage/cache/daraja_token_' . $environment . '_' . $fingerprint . '.json');
    }

    private function assertConfigured(array $keys): void
    {
        if (!config('daraja.enabled', false)) {
            throw new RuntimeException('Daraja is disabled. Set DARAJA_ENABLED=true after providing your API credentials.');
        }

        $missing = [];

        foreach ($keys as $key) {
            if ($this->isPlaceholderValue((string) config('daraja.' . $key, ''))) {
                $missing[] = 'DARAJA_' . strtoupper($key);
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('Missing Daraja configuration: ' . implode(', ', $missing));
        }
    }

    private function isPlaceholderValue(string $value): bool
    {
        return in_array(strtolower(trim($value)), self::PLACEHOLDER_VALUES, true);
    }

    private function credentialFingerprint(): string
    {
        $environment = strtolower((string) config('daraja.environment', 'sandbox'));
        $consumerKey = trim((string) config('daraja.consumer_key', ''));

        return sha1($environment . '|' . $consumerKey);
    }
}
