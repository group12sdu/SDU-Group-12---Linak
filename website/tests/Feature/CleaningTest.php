<?php

use App\Models\CleaningSetting;
use App\Models\Desk;
use App\Models\User;
use App\Services\CleaningService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

test('an admin can save the cleaning schedule with a fixed height', function () {
    $admin = makeCleaningAdmin();

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->put('/admin/cleaning', [
            'enabled' => '1',
            'time' => '21:30',
            'height' => 120,
        ])
        ->assertRedirect('/admin/cleaning');

    $this->assertDatabaseHas('cleaning_settings', [
        'enabled' => 1,
        'time' => '21:30',
        'use_max' => 0,
        'height' => 120,
    ]);
});

test('an admin can start and end cleaning mode', function () {
    $admin = makeCleaningAdmin();
    makeCleaningDesk();

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->post('/admin/cleaning/start')
        ->assertRedirect('/admin/cleaning');

    expect(CleaningSetting::current()->active)->toBeTrue();

    $this->actingAs($admin)
        ->from('/admin/cleaning')
        ->post('/admin/cleaning/end')
        ->assertRedirect('/admin/cleaning');

    expect(CleaningSetting::current()->active)->toBeFalse();
});

test('scheduled cleaning runs once at the configured time', function () {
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
