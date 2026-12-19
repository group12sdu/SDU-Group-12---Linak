<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePresetUser(): User
{
    return User::create([
        'name' => 'Preset User',
        'username' => 'preset-user',
        'password' => 'password',
        'role' => 'employee',
        'standing_height' => 110,
        'sitting_height' => 72,
    ]);
}

test('an employee can save and delete a height preset', function () {
    $user = makePresetUser();

    $this->actingAs($user)
        ->put('/presets/standing', ['height' => 115])
        ->assertRedirect();

    expect($user->fresh()->standing_height)->toBe(115);

    $this->actingAs($user)
        ->delete('/presets/standing')
        ->assertRedirect();

    expect($user->fresh()->standing_height)->toBeNull();
});

test('preset heights must be within the allowed range', function () {
    $user = makePresetUser();

    $this->from('/my-desk')
        ->actingAs($user)
        ->put('/presets/standing', ['height' => 130])
        ->assertRedirect('/my-desk')
        ->assertSessionHasErrors('height');

    expect($user->fresh()->standing_height)->toBe(110);
});

test('standing height must be higher than sitting height', function () {
    $user = makePresetUser();

    $this->from('/my-desk')
        ->actingAs($user)
        ->put('/presets/standing', ['height' => 72])
        ->assertRedirect('/my-desk')
        ->assertSessionHas('toast.0', 'error');

    expect($user->fresh()->standing_height)->toBe(110);
});

test('sitting height must be lower than standing height', function () {
    $user = makePresetUser();

    $this->from('/my-desk')
        ->actingAs($user)
        ->put('/presets/sitting', ['height' => 110])
        ->assertRedirect('/my-desk')
        ->assertSessionHas('toast.0', 'error');

    expect($user->fresh()->sitting_height)->toBe(72);
});
