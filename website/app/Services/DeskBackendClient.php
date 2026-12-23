<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeskBackendClient
{
    public function pairDesk(string $sessionSecret, string $pairingCode, ?string $deskId = null): array
    {
        return $this->request()
            ->post('/api/desks/pair', [
                'session_secret' => $sessionSecret,
                'pairing_code' => $pairingCode,
                'desk_id' => $deskId,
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

    public function getDeskStates(): array
    {
        return $this->request()->get('/api/desks/states')->throw()->json();
    }

    public function createDesk(string $deskId, int $building, int $floor, int $roomId): array
    {
        return $this->request()->post('/api/desks', [
            'desk_id' => $deskId,
            'building' => $building,
            'floor' => $floor,
            'room_id' => $roomId,
        ])->throw()->json();
    }

    public function deleteDesk(string $deskId): array
    {
        return $this->request()->delete('/api/desks/'.rawurlencode($deskId))->throw()->json();
    }

    public function setDeskHeight(string $deskId, int $height): array
    {
        return $this->request()->put('/api/desks/'.rawurlencode($deskId).'/position', [
            'target_height_cm' => $height,
        ])->throw()->json();
    }

    public function startCleaning(string $mode): array
    {
        return $this->request()->post('/api/cleaning/start', ['mode' => $mode])->throw()->json();
    }

    public function endCleaning(): array
    {
        return $this->request()->post('/api/cleaning/end')->throw()->json();
    }

    public function getRoomPresets(): array
    {
        return $this->request()->get('/api/rooms/presets')->throw()->json();
    }

    public function updateRoomPresets(int $roomId, int $cleaningUpCm, int $cleaningDownCm, int $presentationCm): array
    {
        return $this->request()->put('/api/rooms/'.$roomId.'/presets', [
            'cleaning_up_cm' => $cleaningUpCm,
            'cleaning_down_cm' => $cleaningDownCm,
            'presentation_cm' => $presentationCm,
        ])->throw()->json();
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
