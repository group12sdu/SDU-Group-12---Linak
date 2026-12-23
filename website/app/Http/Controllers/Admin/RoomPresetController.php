<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DeskBackendClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoomPresetController extends Controller
{
    public function __construct(private DeskBackendClient $deskBackend)
    {
    }

    public function index()
    {
        $rooms = [];
        $backendError = null;

        try {
            $rooms = $this->deskBackend->getRoomPresets();
        } catch (\Throwable) {
            $backendError = 'Room presets could not be loaded because the backend is unavailable.';
        }

        return view('admin.room-presets', [
            'rooms' => $rooms,
            'backendError' => $backendError,
        ]);
    }

    public function update(Request $request, int $room): RedirectResponse
    {
        $data = $request->validate([
            'cleaning_up_cm' => 'required|integer|between:65,125',
            'cleaning_down_cm' => 'required|integer|between:65,125',
            'presentation_cm' => 'required|integer|between:65,125',
        ]);

        $cleaningUp = (int) $data['cleaning_up_cm'];
        $cleaningDown = (int) $data['cleaning_down_cm'];
        $presentation = (int) $data['presentation_cm'];

        if ($cleaningUp <= $cleaningDown) {
            return back()->withInput()->with('toast', ['error', 'Cleaning up height must be higher than cleaning down height.']);
        }

        try {
            $this->deskBackend->updateRoomPresets($room, $cleaningUp, $cleaningDown, $presentation);
        } catch (\Throwable) {
            return back()->withInput()->with('toast', ['error', "Could not save presets for room {$room}."]);
        }

        return back()->with('toast', ['success', "Presets saved for room {$room}."]);
    }
}
