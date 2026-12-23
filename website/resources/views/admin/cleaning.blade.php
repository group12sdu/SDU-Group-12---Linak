@extends('layouts.app')

@section('title', 'Cleaning')

@section('content')
    <section id="admin-cleaning-view" class="view">
        <article class="cleaning-settings-card">
            <h2>Cleaning preset</h2>
            <p>At the chosen time every desk rises to the cleaning height, so the cleaning staff can reach the floor.</p>

            <form id="cleaning-form" method="POST" action="{{ route('admin.cleaning.update') }}">
                @csrf
                @method('PUT')

                <div class="check-row">
                    <input type="checkbox" id="cleaning-enabled" name="enabled" value="1" @checked(old('enabled', $setting->enabled)) />
                    <label for="cleaning-enabled">Start cleaning mode automatically every day</label>
                </div>

                <label for="cleaning-time">Cleaning staff begins at</label>
                <input type="time" id="cleaning-time" name="time" value="{{ old('time', $setting->time) }}" />

                <label for="cleaning-mode">Cleaning mode</label>
                <div>
                    <select id="cleaning-mode" name="mode">
                        <option value="cleaning_up" @selected(old('mode', $setting->mode) === 'cleaning_up')>Cleaning up
                            (raise desks)</option>
                        <option value="cleaning_down" @selected(old('mode', $setting->mode) === 'cleaning_down')>Cleaning down
                            (lower desks)</option>
                        <option value="presentation" @selected(old('mode', $setting->mode) === 'presentation')>Presentation
                        </option>
                    </select>
                </div>

                <button type="submit" class="primary">Save preset</button>
            </form>
        </article>

        <article class="cleaning-status-card">
            <h2>Cleaning mode</h2>
            <p>Status: <strong id="cleaning-status" @class(['status-active' => $setting->active])>{{ $setting->active ? 'Active' : 'Inactive' }}</strong></p>
            <div class="actions">
                <form method="POST" action="{{ route('admin.cleaning.start') }}">
                    @csrf
                    <input type="hidden" name="mode" value="cleaning_up" />
                    <button type="submit" id="start-cleaning-up" class="primary" @disabled($setting->active && $setting->mode === 'cleaning_up')>Start cleaning up</button>
                </form>
                <form method="POST" action="{{ route('admin.cleaning.start') }}">
                    @csrf
                    <input type="hidden" name="mode" value="cleaning_down" />
                    <button type="submit" id="start-cleaning-down" class="primary" @disabled($setting->active && $setting->mode === 'cleaning_down')>Start cleaning down</button>
                </form>
                <form method="POST" action="{{ route('admin.cleaning.start') }}">
                    @csrf
                    <input type="hidden" name="mode" value="presentation" />
                    <button type="submit" id="start-presentation" class="primary" @disabled($setting->active && $setting->mode === 'presentation')>Start presentation</button>
                </form>
                <form method="POST" action="{{ route('admin.cleaning.end') }}">
                    @csrf
                    <button type="submit" id="end-cleaning" @disabled(!$setting->active)>End cleaning mode (restore
                        heights)</button>
                </form>
            </div>
        </article>
    </section>
@endsection