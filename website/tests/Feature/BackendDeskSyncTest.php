<?php

use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeBackendSyncAdmin(): User
{
    return User::create([
        'name' => 'Backend Sync Admin',
        'username' => 'backend-sync-admin',
        'password' => 'password',
        'role' => 'admin',
    ]);
}

function makeBackendSyncDesk(): Desk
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

test('admin desk creation provisions the backend desk before reporting success', function () {
    Http::fake(['*' => Http::response(['desk_id' => 'B1-F1-R101-D1'], 201)]);

    $this->actingAs(makeBackendSyncAdmin())
        ->post('/admin/desks', [
            'building' => 1,
            'floor' => 1,
            'room' => 101,
            'desk_number' => 1,
        ])
        ->assertRedirect();

    expect(Desk::count())->toBe(1);
    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && str_ends_with($request->url(), '/api/desks')
        && $request['desk_id'] === 'B1-F1-R101-D1'
        && $request['building'] === 1
        && $request['floor'] === 1
        && $request['room_id'] === 101);
});

test('admin desk height changes are sent to the backend before updating the website cache', function () {
    $desk = makeBackendSyncDesk();
    Http::fake(['*' => Http::response(['target_height_cm' => 115], 200)]);

    $this->actingAs(makeBackendSyncAdmin())
        ->patch("/admin/desks/{$desk->id}", ['height' => 115])
        ->assertRedirect();

    expect($desk->fresh()->height)->toBe(115);
    Http::assertSent(fn ($request) => $request->method() === 'PUT'
        && str_ends_with($request->url(), '/api/desks/B1-F1-R101-D1/position')
        && $request['target_height_cm'] === 115);
});

test('admin desk deletion is synchronized with the backend', function () {
    $desk = makeBackendSyncDesk();
    Http::fake(['*' => Http::response(['desk_id' => $desk->code], 200)]);

    $this->actingAs(makeBackendSyncAdmin())
        ->delete("/admin/desks/{$desk->id}")
        ->assertRedirect();

    expect(Desk::count())->toBe(0);
    Http::assertSent(fn ($request) => $request->method() === 'DELETE'
        && str_ends_with($request->url(), '/api/desks/B1-F1-R101-D1'));
});

test('my desk displays current height from the simulator through the backend', function () {
    $desk = makeBackendSyncDesk();
    $user = User::create([
        'name' => 'Desk Viewer',
        'username' => 'desk-viewer',
        'password' => 'password',
        'role' => 'employee',
    ]);
    Http::fake(['*' => Http::response([
        $desk->code => ['current_height_cm' => 96.5, 'status' => 'Normal'],
    ], 200)]);

    $this->actingAs($user)
        ->get('/my-desk')
        ->assertOk()
        ->assertSee('96.5 cm');

    Http::assertSent(fn ($request) => $request->method() === 'GET'
        && str_ends_with($request->url(), '/api/desks/states'));
});

test('admin desk creation is rolled back when backend provisioning fails', function () {
    Http::fake(['*' => Http::response(['error' => 'room not found'], 404)]);

    $this->actingAs(makeBackendSyncAdmin())
        ->from('/admin/desks')
        ->post('/admin/desks', [
            'building' => 1,
            'floor' => 1,
            'room' => 101,
            'desk_number' => 1,
        ])
        ->assertRedirect('/admin/desks')
        ->assertSessionHas('toast.0', 'error');

    expect(Desk::count())->toBe(0);
});
