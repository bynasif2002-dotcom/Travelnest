<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShurjoPayService
{
    public function getToken(): ?array
    {
        return $this->postForm($this->baseUrl() . '/api/get_token', [
            'username' => config('services.shurjopay.username'),
            'password' => config('services.shurjopay.password'),
        ]);
    }

    public function createPayment(array $payload): ?array
    {
        return $this->postForm($this->baseUrl() . '/api/secret-pay', $payload);
    }

    public function verifyPayment(array $payload): ?array
    {
        return $this->postForm($this->baseUrl() . '/api/verification', $payload);
    }

    public function refundPayment(array $payload): ?array
    {
        $refundUrl = config('services.shurjopay.refund_url');
        if (!$refundUrl) {
            throw new \RuntimeException('SHURJOPAY_REFUND_URL is not configured.');
        }

        return $this->postForm($refundUrl, $payload);
    }

    private function baseUrl(): string
    {
        return config('services.shurjopay.sandbox', true)
            ? 'https://sandbox.shurjopayment.com'
            : 'https://engine.shurjopayment.com';
    }

    private function postForm(string $url, array $payload): ?array
    {
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout((int) config('services.shurjopay.timeout', 10))
                ->retry(
                    (int) config('services.shurjopay.retry_times', 2),
                    (int) config('services.shurjopay.retry_delay_ms', 250),
                    function (\Throwable $exception): bool {
                        if ($exception instanceof ConnectionException) {
                            return true;
                        }

                        if ($exception instanceof RequestException) {
                            return in_array($exception->response->status(), [429, 500, 502, 503, 504], true);
                        }

                        return false;
                    },
                    false
                )
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('ShurjoPay connection failed', [
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        return $this->toArray($response, $url);
    }

    private function toArray(Response $response, string $url): ?array
    {
        if (!$response->ok()) {
            Log::warning('ShurjoPay request failed', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return null;
        }

        $data = $response->json();

        if (!is_array($data)) {
            Log::warning('ShurjoPay returned an invalid JSON response', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return null;
        }

        return $data;
    }
}
