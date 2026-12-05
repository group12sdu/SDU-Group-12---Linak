<?php

use App\Models\CleaningSetting;
use App\Models\Desk;
use App\Models\User;
use App\Services\CleaningService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

    $this->actingAs($user)
        ->from('/my-desk')
        ->post("/desks/{$desk->id}/move", ['kind' => 'standing'])
        ->assertRedirect('/my-desk');

    expect($desk->fresh()->height)->toBe(115)
        ->and($desk->fresh()->mode)->toBe('Standing');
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
    $desk = makeSharedDesk();
    $setting = CleaningSetting::current();
    $service = app(CleaningService::class);

    expect($service->start())->toBe(1);
    expect($desk->fresh()->height)->toBe($setting->targetHeight());

    expect($service->end())->toBeTrue();
    expect($desk->fresh()->height)->toBe(72)
        ->and($desk->fresh()->mode)->toBe('Sitting');
});
