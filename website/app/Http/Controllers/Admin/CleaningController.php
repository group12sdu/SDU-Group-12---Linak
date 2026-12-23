<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CleaningSetting;
use App\Models\User;
use App\Services\CleaningService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CleaningController extends Controller
{
    public function __construct(private CleaningService $cleaning) {}

    public function index()
    {
        return view('admin.cleaning', ['setting' => CleaningSetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'time' => ['required', 'date_format:H:i'],
            'mode' => ['required', Rule::in(CleaningSetting::MODES)],
        ], [
            'time.required' => 'Choose the time the cleaning staff begins.',
            'time.date_format' => 'Choose the time the cleaning staff begins.',
        ]);

        $setting = CleaningSetting::current();
        $changes = [
            'enabled' => $request->boolean('enabled'),
            'time' => $data['time'],
            'mode' => $data['mode'],
        ];
        if ($data['time'] !== $setting->time) {
            $changes['last_run_date'] = null; // new time can run again today
        }
        $setting->update($changes);

        $how = match ($setting->mode) {
            'cleaning_down' => 'cleaning down height',
            'presentation' => 'presentation height',
            default => 'cleaning up height',
        };
        $message = $setting->enabled
            ? "Cleaning preset saved: every day at {$setting->time} all desks rise to {$how}."
            : 'Cleaning preset saved. Automatic start is off.';

        return back()->with('toast', ['success', $message]);
    }

    public function start(Request $request): RedirectResponse
    {
        try {
            $count = $this->cleaning->start($request->input('mode'));
        } catch (RequestException) {
            return back()->with('toast', ['error', 'Cleaning mode could not start because the backend or simulator rejected the request.']);
        } catch (ConnectionException) {
            return back()->with('toast', ['error', 'Cleaning mode could not start because the backend or simulator is unavailable.']);
        }
        if ($count === null) {
            return back()->with('toast', ['info', 'Cleaning mode is already on.']);
        }

        $target = CleaningSetting::current()->targetHeight();

        return back()->with('toast', ['warning', "Cleaning mode is ON: {$count} desks raised to {$target} cm and locked."]);
    }

    public function end(): RedirectResponse
    {
        try {
            $ended = $this->cleaning->end();
        } catch (RequestException) {
            return back()->with('toast', ['error', 'Cleaning mode could not end because the backend or simulator rejected the request.']);
        } catch (ConnectionException) {
            return back()->with('toast', ['error', 'Cleaning mode could not end because the backend or simulator is unavailable.']);
        }
        if (! $ended) {
            return back()->with('toast', ['info', 'Cleaning mode is not on.']);
        }

        return back()->with('toast', ['success', 'Cleaning mode ended: desks are returning to their previous heights.']);
    }
}
