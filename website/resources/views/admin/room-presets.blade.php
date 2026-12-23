@extends('layouts.app')

@section('title', 'Room presets')

@section('content')
    <section id="admin-room-presets-view" class="view">
        <article>
            <h2>Room presets</h2>
            <p>View and update the cleaning up, cleaning down, and presentation height presets (in cm) stored in PostgreSQL for each room.</p>

            @if ($backendError)
                <div class="notification notification-error" role="alert" data-sticky>
                    <span class="notification-icon" aria-hidden="true">&#10005;</span>
                    <span class="notification-text">{{ $backendError }}</span>
                </div>
            @endif

            <div class="table-wrap">
                <table class="room-presets-table">
                    <thead>
                        <tr>
                            <th>Room</th>
                            <th>Location</th>
                            <th>Cleaning up (cm)</th>
                            <th>Cleaning down (cm)</th>
                            <th>Presentation (cm)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rooms as $room)
                            @php
                                $roomId = (int) $room['room_id'];
                                $formId = "room-preset-form-{$roomId}";
                                $isSubmittedRow = (string) old('submitted_room_id') === (string) $roomId;
                                $cleaningUp = $isSubmittedRow ? old('cleaning_up_cm') : $room['cleaning_up_cm'];
                                $cleaningDown = $isSubmittedRow ? old('cleaning_down_cm') : $room['cleaning_down_cm'];
                                $presentation = $isSubmittedRow ? old('presentation_cm') : $room['presentation_cm'];
                            @endphp
                            <tr data-room-id="{{ $roomId }}">
                                <td><strong>{{ $roomId }}</strong></td>
                                <td>{{ $room['room_name'] }}</td>
                                <td>
                                    <input type="number"
                                           name="cleaning_up_cm"
                                           form="{{ $formId }}"
                                           value="{{ $cleaningUp }}"
                                           min="{{ \App\Models\User::MIN_HEIGHT }}"
                                           max="{{ \App\Models\User::MAX_HEIGHT }}"
                                           step="1"
                                           aria-label="Cleaning up height for room {{ $roomId }}"
                                           required />
                                </td>
                                <td>
                                    <input type="number"
                                           name="cleaning_down_cm"
                                           form="{{ $formId }}"
                                           value="{{ $cleaningDown }}"
                                           min="{{ \App\Models\User::MIN_HEIGHT }}"
                                           max="{{ \App\Models\User::MAX_HEIGHT }}"
                                           step="1"
                                           aria-label="Cleaning down height for room {{ $roomId }}"
                                           required />
                                </td>
                                <td>
                                    <input type="number"
                                           name="presentation_cm"
                                           form="{{ $formId }}"
                                           value="{{ $presentation }}"
                                           min="{{ \App\Models\User::MIN_HEIGHT }}"
                                           max="{{ \App\Models\User::MAX_HEIGHT }}"
                                           step="1"
                                           aria-label="Presentation height for room {{ $roomId }}"
                                           required />
                                </td>
                                <td>
                                    <form id="{{ $formId }}" method="POST" action="{{ route('admin.room-presets.update', $roomId) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="submitted_room_id" value="{{ $roomId }}" />
                                        <button type="submit" class="primary">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            @unless ($backendError)
                                <tr><td colspan="6" class="empty-state">No rooms found.</td></tr>
                            @endunless
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection

