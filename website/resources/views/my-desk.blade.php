@extends('layouts.app')

@section('title', 'My desk')

@section('content')
    @php
        $mode = match (true) {
            $locked => 'Cleaning mode is on: your desk is raised and locked.',
            $user->desk_height === $user->standing_height => 'Your desk is currently at standing height.',
            $user->desk_height === $user->sitting_height => 'Your desk is currently at sitting height.',
            default => 'Hardware control is not connected.',
        };
    @endphp

    <section id="my-desk-view" class="view">
        <div class="dashboard-heading">
            <div>
                <p class="eyebrow">Workspace Overview</p>
                <h2>Welcome Back, <span class="current-user-name">{{ $user->name }}</span></h2>
                <p>Manage your desk, personalize your presets, and build healthier habits.</p>
            </div>
            <div class="system-status">
                <span class="status-dot"></span>
                Demo Environment
            </div>
        </div>

        <article>
            <h2>My height presets</h2>
            <div class="card-row">
                @foreach (\App\Models\User::KINDS as $kind)
                    @php $value = $user->preset($kind); @endphp
                    <div class="preset-card" data-preset="{{ $kind }}">
                        <h3>{{ ucfirst($kind) }}</h3>
                        <form method="POST" action="{{ route('presets.update', $kind) }}" style="margin: 12px 0;">
                            @csrf
                            @method('PUT')
                            <input type="number" id="{{ $kind }}-input" name="height" data-autosubmit
                                   min="{{ \App\Models\User::MIN_HEIGHT }}" max="{{ \App\Models\User::MAX_HEIGHT }}" step="1"
                                   value="{{ $value }}" placeholder="--"
                                   aria-label="{{ ucfirst($kind) }} height (cm)"
                                   style="border: none; background: transparent; padding: 0; width: 110px; font-size: 2.3rem; font-weight: 800; color: #14283f;" />
                            <span style="font-size: 2.3rem; font-weight: 800; color: #14283f;">cm</span>
                        </form>

                        <div class="preset-view actions">
                            <form method="POST" action="{{ route('my-desk.use') }}">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $kind }}" />
                                <button type="submit" id="{{ $kind }}-preset" class="primary preset-use"
                                        @disabled($value === null || $locked)
                                        title="{{ $locked ? 'Desks are locked during cleaning mode' : ($value === null ? 'Set a '.$kind.' height first' : '') }}">
                                    Use {{ $kind }} height
                                </button>
                            </form>
                            @if ($value !== null)
                                <form method="POST" action="{{ route('presets.destroy', $kind) }}"
                                      data-confirm="Delete your {{ $kind }} preset?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="danger preset-delete">Delete</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </article>

        <article>
            <h2>Desks</h2>
            <p>Pick a desk and move it to one of your presets.</p>
            @if ($stateError)
                <p class="hint" role="status">{{ $stateError }}</p>
            @endif
            <div class="table-wrap">
                <table class="shared-desk-table">
                    <thead>
                        <tr>
                            <th>Desk</th><th>Location</th><th>Height</th><th>Pair</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($desks as $desk)
                            <tr data-desk-id="{{ $desk->code }}" @style(['opacity: 0.4' => ($pairedDeskId && $pairedDeskId !== $desk->id) || ($desk->paired_user_id && $desk->paired_user_id !== $user->id)])>
                                <td><strong>{{ $desk->code }}</strong></td>
                                <td class="desk-location">
                                    Building {{ $desk->building }},
                                    Floor {{ $desk->floor }},
                                    Room {{ $desk->room }},
                                    Desk {{ $desk->desk_number }}
                                </td>
                                @php $liveState = $deskStates[$desk->code] ?? null; @endphp
                                <td>
                                    <span class="desk-height">{{ $liveState['current_height_cm'] ?? $desk->height }} cm</span>
                                    <span @class(['desk-mode', 'is-standing' => $desk->mode === 'Standing', 'is-cleaning' => $desk->mode === 'Cleaning'])>{{ ($liveState['availability'] ?? null) === 'powered_off' ? 'Powered off' : ($liveState['status'] ?? $desk->mode) }}</span>
                                </td>
                                <td>
                                    @if ($desk->paired_user_id === $user->id)
                                        <span class="desk-mode is-standing">Paired</span>
                                        <form method="POST" action="{{ route('desks.unpair', $desk) }}">
                                            @csrf
                                            <button type="submit">Unpair</button>
                                        </form>
                                    @elseif ($desk->paired_user_id)
                                        <span class="desk-mode is-cleaning">In use</span>
                                    @elseif (! $pairedDeskId)
                                        <form method="POST" action="{{ route('desks.pair', $desk) }}" class="actions pairing-form">
                                            @csrf
                                            <label class="sr-only" for="pairing-code-{{ $desk->id }}">Pairing code for {{ $desk->code }}</label>
                                            <input type="text" inputmode="numeric" pattern="[0-9]*" id="pairing-code-{{ $desk->id }}" name="pairing_code" class="pairing-code-input" placeholder="Pairing code" autocomplete="off" required />
                                            <button type="submit">Pair</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">No desks yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection
