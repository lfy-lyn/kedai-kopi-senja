<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class SupplierService
{
    public function getHargaBahan(): array
    {
        $baseUrl = config('services.supplier.base_url');
        $apiKey = config('services.supplier.api_key');

        if (empty($baseUrl) || empty($apiKey)) {
            throw new RuntimeException('Konfigurasi Supplier API belum lengkap.');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                ])
                ->connectTimeout(5)
                ->timeout(15)
                ->get(rtrim($baseUrl, '/') . '/harga-bahan');

            if (!$response->successful()) {
                Log::warning('Supplier API gagal memberikan harga bahan.', [
                    'status' => $response->status(),
                ]);

                throw new RuntimeException(
                    "Supplier API mengembalikan HTTP {$response->status()}."
                );
            }

            $data = $response->json();

            if (
                !is_array($data) ||
                !isset($data['diperbarui'], $data['data']) ||
                !is_array($data['data'])
            ) {
                throw new RuntimeException('Format respons Supplier API tidak valid.');
            }

            return $data;
        } catch (ConnectionException $e) {
            Log::warning('Supplier API tidak dapat dihubungi.', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Supplier API tidak tersedia.',
                previous: $e
            );
        }
    }
}
