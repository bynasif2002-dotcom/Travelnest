<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SSLCommerzService
{
    public function initiatePayment(array $payload): ?array
    {
        return $this->postForm($this->sandboxUrl() . '/gwprocess/v4/api.php', $payload);
    }

    public function verifyPayment(string $validationId): ?array
    {
        return $this->postForm($this->sandboxUrl() . '/validator/api/validationserverAPI.php', [
            'val_id' => $validationId,
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
            'v' => '1',
            'format' => 'json',
        ]);
    }

    private function sandboxUrl(): string
    {
        return 'https://sandbox.sslcommerz.com';
    }

    private function postForm(string $url, array $payload): ?array
    {
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(10)
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('SSLCommerz connection failed', [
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
            Log::warning('SSLCommerz request failed', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return null;
        }

        $data = $response->json();

        if (!is_array($data)) {
            Log::warning('SSLCommerz returned an invalid JSON response', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return null;
        }

        return $data;
    }
}
