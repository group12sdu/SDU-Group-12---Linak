<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desk;
use App\Models\User;
use App\Services\CleaningService;
use App\Services\DeskBackendClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeskController extends Controller
{
    public function __construct(
        private CleaningService $cleaning,
        private DeskBackendClient $deskBackend,
    ) {}

    public function index()
    {
        $desks = Desk::query()
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('room')
            ->orderBy('desk_number')
            ->get();
        $stateError = null;
        try {
            $deskStates = $this->deskBackend->getDeskStates();
            if ($desks->contains(fn (Desk $desk) => ! array_key_exists($desk->code, $deskStates))) {
                $stateError = 'Some desks have no live simulator state; their displayed heights are the last website values.';
            }
        } catch (RequestException|ConnectionException) {
            $deskStates = [];
            $stateError = 'Live desk state is unavailable; displayed heights are the last website values.';
        }

        return view('admin.desks', [
            'desks' => $desks,
            'deskStates' => $deskStates,
            'stateError' => $stateError,
            'locked' => $this->cleaning->isActive(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'building' => ['required', 'integer', 'min:1'],
            'floor' => ['required', 'integer', 'min:0'],
            'room' => ['required', 'integer', 'min:1'],
            'desk_number' => ['required', 'integer', 'min:1', Rule::unique('desks')->where(
                fn ($q) => $q->where('building', $request->input('building'))
                    ->where('floor', $request->input('floor'))
                    ->where('room', $request->input('room'))
            )]
        ], [
            'desk_number.unique' => "That desk already exists."
        ]);

        $desk = Desk::create($data + ['height' => 72, 'mode' => 'Sitting']);
        try {
            $this->deskBackend->createDesk($desk->code, (int) $desk->building, (int) $desk->floor, (int) $desk->room);
        } catch (RequestException) {
            $desk->delete();
            return back()->with('toast', ['error', 'The backend rejected desk provisioning; no website desk was created.']);
        } catch (ConnectionException) {
            $desk->delete();
            return back()->with('toast', ['error', 'The desk was not added because the backend or simulator is unavailable.']);
        }

        return back()->with('toast',['success', "Desk {$desk->code} added."]);
    }

    public function updateHeight(Request $request, Desk $desk): RedirectResponse
    {
        if ($this->cleaning->isActive()) {
            return back()->with('toast', ['warning', "Desks are locked while the cleaning mode is on."]);
        }

        $validator = validator($request->all(), [
            'height' => [
                'required',
                'integer',
                'between:' . User::MIN_HEIGHT . ',' . User::MAX_HEIGHT,
            ],
        ]);
        if ($validator->fails()) {
            return back()->with('toast', ['error', "Desk {$desk->code}: enter a whole number between ".User::MIN_HEIGHT." and ".User::MAX_HEIGHT." cm."]);
        }

        $height = (int) $request->input('height');
        try {
            $this->deskBackend->setDeskHeight($desk->code, $height);
        } catch (RequestException) {
            return back()->with('toast', ['error', "The backend rejected the requested height for desk {$desk->code}."]);
        } catch (ConnectionException) {
            return back()->with('toast', ['error', "Desk {$desk->code} was not changed because the backend or simulator is unavailable."]);
        }

        $desk->update(['height' => $height, 'mode' => 'Custom']);
        return back()->with('toast', ['success', "Desk {$desk->code} target set to {$height} cm."]);
    }

    public function destroy(Desk $desk): RedirectResponse
    {
        $code = $desk->code;
        try {
            $this->deskBackend->deleteDesk($code);
        } catch (RequestException) {
            return back()->with('toast', ['error', "The backend rejected removal of desk {$code}."]);
        } catch (ConnectionException) {
            return back()->with('toast', ['error', "Desk {$code} was not removed because the backend or simulator is unavailable."]);
        }
        $desk->delete();

        return back()->with('toast', ['warning', "Desk {$code} removed."]);
    }
}
