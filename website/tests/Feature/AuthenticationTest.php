<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeAuthUser(string $role = 'employee', string $username = 'test-user'): User
{
    return User::create([
        'name' => ucfirst($role),
        'username' => $username,
        'password' => 'password',
        'role' => $role,
        'standing_height' => 110,
        'sitting_height' => 72,
    ]);
}

test('guests are redirected to login when visiting the desk page', function () {
    $this->get('/my-desk')
        ->assertRedirect('/login');
});

test('an employee can log in and access their desk page', function () {
    makeAuthUser();

    $this->post('/login', [
        'username' => 'test-user',
        'password' => 'password',
    ])
        ->assertRedirect('/my-desk');

    $this->assertAuthenticatedAs(User::where('username', 'test-user')->first());
    $this->get('/my-desk')->assertOk();
});

test('invalid credentials are rejected', function () {
    makeAuthUser();

    $this->from('/login')
        ->post('/login', [
            'username' => 'test-user',
            'password' => 'wrong-password',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('employees cannot access admin pages', function () {
    $this->actingAs(makeAuthUser());

    $this->get('/admin/desks')->assertForbidden();
});

test('admins can access admin pages', function () {
    $this->actingAs(makeAuthUser('admin', 'admin-user'));

    $this->get('/admin/desks')->assertOk();
});
