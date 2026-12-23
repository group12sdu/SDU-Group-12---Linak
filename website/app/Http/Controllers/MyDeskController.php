<?php

namespace App\Http\Controllers;

use App\Models\Desk;
use App\Models\User;
use App\Services\CleaningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

class MyDeskController extends Controller
{
    public function __construct(
        private CleaningService $cleaning,
        private \App\Services\DeskBackendClient $deskBackend,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $desks = Desk::orderBy('building')->orderBy('floor')->orderBy('room')->orderBy('desk_number')->get();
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

        return view('my-desk', [
            'user' => $user,
            'desks' => $desks,
            'deskStates' => $deskStates,
            'stateError' => $stateError,
            'locked' => $this->cleaning->isActive(),
            'pairedDeskId' => $request->session()->get('paired_desk_id'),
        ]);
    }

    public function deskStates(): JsonResponse
    {
        try {
            return response()->json($this->deskBackend->getDeskStates());
        } catch (RequestException|ConnectionException) {
            return response()->json([], 503);
        }
    }

    public function updatePreset(Request $request, string $kind): RedirectResponse
    {
        abort_unless(in_array($kind, User::KINDS, true), 404);
        $user = $request->user();

        $data = $request->validate([
            'height' => ['required', 'integer', 'between:'.User::MIN_HEIGHT.','.User::MAX_HEIGHT],
        ], [
            'height.required' => 'Enter a whole number between '.User::MIN_HEIGHT.' and '.User::MAX_HEIGHT.' cm.',
            'height.integer' => 'Enter a whole number between '.User::MIN_HEIGHT.' and '.User::MAX_HEIGHT.' cm.',
            'height.between' => 'Enter a whole number between '.User::MIN_HEIGHT.' and '.User::MAX_HEIGHT.' cm.'
        ]);
        $value = (int) $data['height'];

        if ($kind === 'standing' && $user->sitting_height !== null && $value <= $user->sitting_height) {
            return back()->with('toast', ['error', "The standing height must be higher than your sitting height ({$user->sitting_height} cm)."]);
        }
        if ($kind === 'sitting' && $user->standing_height !== null && $value >= $user->standing_height) {
            return back()->with('toast', ['error', "The sitting height must be lower than your standing height ({$user->standing_height} cm)."]);
        }

        $user->update([$kind.'_height' => $value]);

        return back()->with('toast', ['success', ucfirst($kind)." preset saved: {$value} cm."]);
    }

    public function deletePreset(Request $request, string $kind): RedirectResponse
    {
        abort_unless(in_array($kind, User::KINDS, true), 404);

        $request->user()->update([$kind.'_height' => null]);

        return back()->with('toast', ['info', ucfirst($kind)." preset deleted."]);
    }

    public function pairDesk(Request $request, Desk $desk): RedirectResponse
    {
        $pairingCode = $request->validate([
            'pairing_code' => ['required', 'integer', 'digits_between:1,12'],
        ])['pairing_code'];
        $sessionSecret = $desk->backend_session_secret ?: Str::random(64);

        try {
            $response = $this->deskBackend->pairDesk($sessionSecret, (string) $pairingCode, $desk->code);
        } catch (RequestException) {
            return back()->with('toast', ['error', 'The desk backend rejected the pairing request.']);
        } catch (\Throwable) {
            return back()->with('toast', ['error', 'The desk backend is unavailable.']);
        }

        if (isset($response['error'])) {
            return back()->with('toast', ['error', $response['error']]);
        }

        $desk->update([
            'backend_session_secret' => $sessionSecret,
            'backend_paired_at' => now(),
        ]);
        $request->session()->put('paired_desk_id', $desk->id);

        return back()->with('toast', ['success', "Desk {$desk->code} paired successfully."]);
    }

    public function unpairDesk(Request $request, Desk $desk): RedirectResponse
    {
        $desk->update(['backend_session_secret' => null, 'backend_paired_at' => null, 'mode' => 'Sitting']);
        if ($request->session()->get('paired_desk_id') === $desk->id) {
            $request->session()->forget('paired_desk_id');
        }

        return back()->with('toast', ['info', "Desk {$desk->code} unpaired."]);
    }

    public function moveDesk(Request $request, Desk $desk): RedirectResponse
    {
        $kind = $request->validate(['kind' => ['required', Rule::in(User::KINDS)]])['kind'];
        if ($this->cleaning->isActive()) {
            return back()->with('toast', ['warning', "Desks are locked while the cleaning mode is on."]);
        }

        $height = $request->user()->preset($kind);
        if ($height === null) {
            return back()->with('toast', ['error', "You have no {$kind} preset yet. Set one first."]);
        }

        if (! $desk->backend_session_secret) {
            return back()->with('toast', ['warning', "Pair desk {$desk->code} with its pairing code before moving it."]);
        }

        try {
            $response = $this->deskBackend->moveDesk($desk->backend_session_secret, (int) $height);
        } catch (RequestException) {
            return back()->with('toast', ['error', 'The desk backend rejected the movement request.']);
        } catch (\Throwable) {
            return back()->with('toast', ['error', 'The desk backend is unavailable.']);
        }

        if (isset($response['error']) || (($response['success'] ?? true) === false)) {
            return back()->with('toast', ['error', $response['error'] ?? 'The physical desk did not accept the movement request.']);
        }

        $desk->update(['height' => $height, 'mode' => ucfirst($kind)]);

        return back()->with('toast', ['success', "Desk {$desk->code} moved to {$height} cm ({$kind}). "]);
    }

    public function useOwnDesk(Request $request): RedirectResponse
    {
        $kind = $request->validate([
            'kind' => ['required', Rule::in(User::KINDS)],
        ])['kind'];

        if ($this->cleaning->isActive()) {
            return back()->with('toast', [
                'warning',
                'Desks are locked while in cleaning mode.',
            ]);
        }

        $user = $request->user();
        $height = $user->preset($kind);

        if ($height === null) {
            return back()->with('toast', [
                'error',
                "You have no {$kind} preset yet. Set one first.",
            ]);
        }

        if ($desk = Desk::find($request->session()->get('paired_desk_id'))) {
            $user->update(['desk_height' => $height]);

            return $this->moveDesk($request, $desk);
        }

        $user->update(['desk_height' => $height]);

        return back()->with('toast', [
            'success',
            "Your website desk state was set to {$height} cm ({$kind}).",
        ]);
    }
}
