<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class GoogleIdentityService
{
    public function verifyIdToken(string $idToken): array
    {
        $response = Http::acceptJson()
            ->timeout(10)
            ->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

        if (!$response->ok()) {
            throw ValidationException::withMessages([
                'id_token' => 'Token Google tidak valid.',
            ]);
        }

        $payload = $response->json();
        $clientIds = config('google.auth.client_ids', []);

        if (!$clientIds) {
            throw ValidationException::withMessages([
                'id_token' => 'GOOGLE_CLIENT_ID belum dikonfigurasi.',
            ]);
        }

        if (!in_array($payload['aud'] ?? null, $clientIds, true)) {
            throw ValidationException::withMessages([
                'id_token' => 'Audience Google token tidak sesuai aplikasi.',
            ]);
        }

        if (!in_array($payload['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw ValidationException::withMessages([
                'id_token' => 'Issuer Google token tidak valid.',
            ]);
        }

        if ((int) ($payload['exp'] ?? 0) < time()) {
            throw ValidationException::withMessages([
                'id_token' => 'Token Google sudah kedaluwarsa.',
            ]);
        }

        if (!filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'id_token' => 'Email Google belum terverifikasi.',
            ]);
        }

        if (empty($payload['email']) || empty($payload['sub'])) {
            throw ValidationException::withMessages([
                'id_token' => 'Token Google tidak berisi identitas pengguna yang lengkap.',
            ]);
        }

        return $payload;
    }
}
