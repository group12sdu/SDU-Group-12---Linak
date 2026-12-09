<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeskBackendClient
{
    public function pairDesk(string $sessionSecret, string $pairingCode): array
    {
        return $this->request()
            ->post('/api/desks/pair', [
                'session_secret' => $sessionSecret,
                'pairing_code' => $pairingCode,
            ])
            ->throw()
            ->json();
    }

    public function moveDesk(string $sessionSecret, int $height): array
    {
        return $this->request()
            ->put('/api/desks/move', [
                'session_secret' => $sessionSecret,
                'target_height_cm' => $height,
            ])
            ->throw()
            ->json();
    }

    private function request()
    {
        $request = Http::baseUrl(config('services.desk_backend.url'))
            ->acceptJson()
            ->timeout(10);

        if ($token = config('services.desk_backend.token')) {
            $request = $request->withToken($token);
        }

        return $request;
    }
}
