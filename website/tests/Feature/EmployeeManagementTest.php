<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeEmployeeManagementAdmin(): User
{
    return User::create([
        'name' => 'Admin User',
        'username' => 'admin-user',
        'password' => 'password',
        'role' => 'admin',
        'standing_height' => 110,
        'sitting_height' => 72,
    ]);
}

test('an admin can create an employee', function () {
    $this->actingAs(makeEmployeeManagementAdmin());

    $this->post('/admin/employees', [
        'name' => 'New Employee',
        'username' => 'new-employee',
        'password' => 'employee-password',
        'role' => 'employee',
        'standing_height' => 112,
        'sitting_height' => 74,
    ])->assertRedirect('/admin/employees');

    $this->assertDatabaseHas('users', [
        'name' => 'New Employee',
        'username' => 'new-employee',
        'role' => 'employee',
        'standing_height' => 112,
        'sitting_height' => 74,
    ]);

    $this->get('/admin/employees')
        ->assertOk()
        ->assertSee('New Employee')
        ->assertSee('new-employee');
});

test('an admin can update an employee without changing the password', function () {
    $admin = makeEmployeeManagementAdmin();
    $employee = User::create([
        'name' => 'Old Name',
        'username' => 'old-username',
        'password' => 'old-password',
        'role' => 'employee',
        'standing_height' => 110,
        'sitting_height' => 72,
    ]);
    $originalPassword = $employee->password;

    $this->actingAs($admin)
        ->put("/admin/employees/{$employee->id}", [
            'name' => 'Updated Name',
            'username' => 'updated-username',
            'password' => '',
            'role' => 'employee',
            'standing_height' => 115,
            'sitting_height' => 75,
        ])
        ->assertRedirect('/admin/employees');

    $employee->refresh();

    expect($employee->name)->toBe('Updated Name')
        ->and($employee->username)->toBe('updated-username')
        ->and($employee->password)->toBe($originalPassword)
        ->and($employee->standing_height)->toBe(115)
        ->and($employee->sitting_height)->toBe(75);
});

test('an admin can delete another user', function () {
    $admin = makeEmployeeManagementAdmin();
    $employee = User::create([
        'name' => 'Delete Me',
        'username' => 'delete-me',
        'password' => 'password',
        'role' => 'employee',
    ]);

    $this->actingAs($admin)
        ->from('/admin/employees')
        ->delete("/admin/employees/{$employee->id}")
        ->assertRedirect('/admin/employees');

    $this->assertDatabaseMissing('users', ['id' => $employee->id]);
});

test('an admin cannot delete or demote their own account', function () {
    $admin = makeEmployeeManagementAdmin();
    $this->actingAs($admin);

    $this->delete("/admin/employees/{$admin->id}")
        ->assertRedirect();

    $this->put("/admin/employees/{$admin->id}", [
        'name' => $admin->name,
        'username' => $admin->username,
        'password' => '',
        'role' => 'employee',
    ])->assertRedirect();

    expect($admin->fresh()->role)->toBe('admin');
});

test('employee heights must have standing higher than sitting', function () {
    $this->actingAs(makeEmployeeManagementAdmin());

    $this->from('/admin/employees')
        ->followingRedirects()
        ->post('/admin/employees', [
            'name' => 'Invalid Heights',
            'username' => 'invalid-heights',
            'password' => 'password',
            'role' => 'employee',
            'standing_height' => 70,
            'sitting_height' => 80,
        ])
        ->assertOk()
        ->assertSee('The standing height must be higher than the sitting height.');

    $this->assertDatabaseMissing('users', ['username' => 'invalid-heights']);
});
