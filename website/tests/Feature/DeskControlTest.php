<?php

use App\Models\CleaningSetting;
use App\Models\Desk;
use App\Models\User;
use App\Services\CleaningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeDeskControlUser(): User
{
    return User::create([
        'name' => 'Desk User',
        'username' => 'desk-user',
        'password' => 'password',
        'role' => 'employee',
        'standing_height' => 115,
        'sitting_height' => 72,
    ]);
}

function makeSharedDesk(): Desk
{
    return Desk::create([
        'building' => 1,
        'floor' => 1,
        'room' => 101,
        'desk_number' => 1,
        'height' => 72,
        'mode' => 'Sitting',
    ]);
}

test('an employee can move a shared desk to a saved preset', function () {
    $user = makeDeskControlUser();
    $desk = makeSharedDesk();
    $desk->update(['backend_session_secret' => 'test-secret']);
    Http::fake(['*' => Http::response(['success' => true], 200)]);

    $this->actingAs($user)
        ->from('/my-desk')
        ->post("/desks/{$desk->id}/move", ['kind' => 'standing'])
        ->assertRedirect('/my-desk');

    expect($desk->fresh()->height)->toBe(115)
        ->and($desk->fresh()->mode)->toBe('Standing');

    Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:8001/api/desks/move'
        && $request['session_secret'] === 'test-secret'
        && $request['target_height_cm'] === 115);
});

test('an employee can pair a shared desk through the backend', function () {
    $user = makeDeskControlUser();
    $desk = makeSharedDesk();
    Http::fake(['*' => Http::response(['pairing_code' => '4821'], 201)]);

    $this->actingAs($user)
        ->from('/my-desk')
        ->post("/desks/{$desk->id}/pair", ['pairing_code' => '4821'])
        ->assertRedirect('/my-desk')
        ->assertSessionHas('toast.0', 'success');

    expect($desk->fresh()->backend_session_secret)->not->toBeNull()
        ->and($desk->fresh()->backend_paired_at)->not->toBeNull();
});

test('desk state is not changed when the backend rejects movement', function () {
    $user = makeDeskControlUser();
    $desk = makeSharedDesk();
    $desk->update(['backend_session_secret' => 'test-secret']);
    Http::fake(['*' => Http::response(['error' => 'not paired'], 404)]);

    $this->actingAs($user)
        ->from('/my-desk')
        ->post("/desks/{$desk->id}/move", ['kind' => 'standing'])
        ->assertRedirect('/my-desk')
        ->assertSessionHas('toast.0', 'error');

    expect($desk->fresh()->height)->toBe(72)
        ->and($desk->fresh()->mode)->toBe('Sitting');
});

test('desk movement is rejected when the requested preset is missing', function () {
    $user = makeDeskControlUser();
    $user->update(['standing_height' => null]);
    $desk = makeSharedDesk();

    $this->actingAs($user)
        ->from('/my-desk')
        ->post("/desks/{$desk->id}/move", ['kind' => 'standing'])
        ->assertRedirect('/my-desk')
        ->assertSessionHas('toast.0', 'error');

    expect($desk->fresh()->height)->toBe(72);
});

test('cleaning mode blocks shared desk movement', function () {
    $user = makeDeskControlUser();
    $desk = makeSharedDesk();
    CleaningSetting::current()->update(['active' => true]);

    $this->actingAs($user)
        ->from('/my-desk')
        ->post("/desks/{$desk->id}/move", ['kind' => 'standing'])
        ->assertRedirect('/my-desk')
        ->assertSessionHas('toast.0', 'warning');

    expect($desk->fresh()->height)->toBe(72);
});

test('cleaning mode restores desk height after it ends', function () {
    Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);
    $desk = makeSharedDesk();
    $setting = CleaningSetting::current();
    $service = app(CleaningService::class);

    expect($service->start())->toBe(1);
    expect($desk->fresh()->height)->toBe($setting->targetHeight());

    expect($service->end())->toBeTrue();
    expect($desk->fresh()->height)->toBe(72)
        ->and($desk->fresh()->mode)->toBe('Sitting');
});
