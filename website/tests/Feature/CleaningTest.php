<?php

use App\Models\CleaningSetting;
use App\Models\Desk;
use App\Models\User;
use App\Services\CleaningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeCleaningAdmin(): User
{
    return User::create([
        'name' => 'Cleaning Admin',
        'username' => 'cleaning-admin',
        'password' => 'password',
        'role' => 'admin',
    ]);
}

function makeCleaningDesk(int $number = 1): Desk
{
    return Desk::create([
        'building' => 1,
        'floor' => 1,
        'room' => 101,
        'desk_number' => $number,
        'height' => 80,
        'mode' => 'Custom',
    ]);
}

test('an admin can save the cleaning schedule with a cleaning mode', function () {
    $admin = makeCleaningAdmin();

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->put('/admin/cleaning', [
            'enabled' => '1',
            'time' => '21:30',
            'mode' => 'cleaning_down',
        ])
        ->assertRedirect('/admin/cleaning');

    $this->assertDatabaseHas('cleaning_settings', [
        'enabled' => 1,
        'time' => '21:30',
        'mode' => 'cleaning_down',
    ]);
});

test('an admin can start cleaning up or cleaning down and end cleaning mode', function () {
    Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);
    $admin = makeCleaningAdmin();
    $desk = makeCleaningDesk();

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->post('/admin/cleaning/start', ['mode' => 'cleaning_up'])
        ->assertRedirect('/admin/cleaning');

    expect(CleaningSetting::current()->active)->toBeTrue()
        ->and(CleaningSetting::current()->mode)->toBe('cleaning_up');

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->post('/admin/cleaning/start', ['mode' => 'presentation'])
        ->assertRedirect('/admin/cleaning');

    expect(CleaningSetting::current()->active)->toBeTrue()
        ->and(CleaningSetting::current()->mode)->toBe('presentation')
        ->and($desk->fresh()->previous_height)->toBe(80);

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->post('/admin/cleaning/end')
        ->assertRedirect('/admin/cleaning');

    expect(CleaningSetting::current()->active)->toBeFalse()
        ->and($desk->fresh()->height)->toBe(80);
    Http::assertSent(fn($request) => $request->method() === 'POST'
        && str_ends_with($request->url(), '/api/cleaning/start')
        && $request['mode'] === 'presentation');
    Http::assertSent(fn($request) => $request->method() === 'POST'
        && str_ends_with($request->url(), '/api/cleaning/end'));
});

test('scheduled cleaning runs once at the configured time', function () {
    Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);
    makeCleaningDesk();
    $setting = CleaningSetting::current();
    $setting->update([
        'enabled' => true,
        'time' => now()->format('H:i'),
        'last_run_date' => null,
    ]);

    $service = app(CleaningService::class);

    expect($service->runScheduled())->toBeTrue()
        ->and($service->runScheduled())->toBeFalse()
        ->and(CleaningSetting::current()->active)->toBeTrue();
});

test('scheduled cleaning is not marked as run when the backend rejects the request', function () {
    $setting = CleaningSetting::current();
    $setting->update([
        'enabled' => true,
        'time' => now()->format('H:i'),
        'last_run_date' => null,
    ]);
    Http::fake(['*' => Http::response(['error' => 'simulator unavailable'], 503)]);

    expect(fn() => app(CleaningService::class)->runScheduled())
        ->toThrow(\Illuminate\Http\Client\RequestException::class);

    expect(CleaningSetting::current()->last_run_date)->toBeNull()
        ->and(CleaningSetting::current()->active)->toBeFalse();
});
