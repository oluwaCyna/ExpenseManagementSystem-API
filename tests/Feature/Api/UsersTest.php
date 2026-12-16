<?php

use App\Models\Company;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->user = User::factory()->create([
        'company_id' => $this->company->id,
        'role' => 'Admin',
    ]);
    Sanctum::actingAs($this->user, ['*']);
});

test('fetches a list of users for the authenticated user\'s company', function () {
    User::factory()->count(5)->create([
        'company_id' => $this->company->id,
    ]);

    $response = $this->getJson('/api/users');

    $response->assertOk();
    expect($response['data'])->toHaveCount(6);
});

test('authenticated user cannot see users from another company', function () {
    User::factory()->count(5)->create([
        'company_id' => $this->company->id,
    ]);

    $anotherCompany = Company::factory()->create();
    User::factory(3)->create([
        'company_id' => $anotherCompany->id,
    ]);

    $response = $this->getJson('/api/users');

    $response->assertOk();

    expect(User::all())->toHaveCount(9);
    expect($response['data'])->toHaveCount(6);
});

test('creates a new user', function () {
    $response = $this->postJson('/api/users', [
        'name' => 'Jane Doe',
        'email' => 'doe@gmail.com',
        'role' => 'Manager',
        'password' => 'password',
    ]);

    $response->assertCreated();
    expect($response['data'])
        ->name->toBe('Jane Doe')
        ->email->toBe('doe@gmail.com')
        ->role->toBe('Manager');
});

test('update an existing user role', function () {
    $user = User::factory()->create([
        'company_id' => $this->company->id,
        'name' => 'Jane Doe',
        'email' => 'doe@gmail.com',
        'role' => 'Manager',
        'password' => 'password',
    ]);

    $response = $this->putJson("/api/users/{$user->id}", [
        'role' => 'Employee',
    ]);

    $response->assertOk();
    expect($response['data']['role'])->toBe('Employee');
});

test('only admin can update an existing user role', function () {
    $user = User::factory()->create([
        'company_id' => $this->company->id,
        'name' => 'Jane Doe',
        'email' => 'doe@gmail.com',
        'role' => 'Manager',
        'password' => 'password',
    ]);

    $employeeUser = User::factory()->create([
        'company_id' => $this->company->id,
        'role' => 'Employee',
    ]);

    Sanctum::actingAs($employeeUser, ['*']);

    $response = $this->putJson("/api/users/{$user->id}", [
        'role' => 'Employee',
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'status' => 'error',
            'message' => 'Forbidden',
        ]);

    expect(User::find($user->id)->isManager())->toBeTrue();

    $managerUser = User::factory()->create([
        'company_id' => $this->company->id,
        'role' => 'Manager',
    ]);
    Sanctum::actingAs($managerUser, ['*']);

    $response = $this->putJson("/api/users/{$user->id}", [
        'role' => 'Employee',
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'status' => 'error',
            'message' => 'Forbidden',
        ]);

    expect(User::find($user->id)->isManager())->toBeTrue();
});

test('admin cannot update a user from another company', function () {
    $anotherCompany = Company::factory()->create();

    $user = User::factory()->create([
        'company_id' => $anotherCompany->id,
        'role' => 'Manager',
    ]);

    $response = $this->putJson("/api/users/{$user->id}", [
        'role' => 'Employee',
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'status' => 'error',
            'message' => 'Forbidden',
        ]);

    expect(User::find($user->id)->isManager())->toBeTrue();
});

test('created user is assigned to the authenticated admin company', function () {
    $anotherCompany = Company::factory()->create();

    $response = $this->postJson('/api/users', [
        'name' => 'Jane Doe',
        'email' => 'jane@gmail.com',
        'role' => 'Manager',
        'password' => 'password',
        'company_id' => $anotherCompany->id,
    ]);

    $response->assertCreated();

    $user = User::where('email', 'jane@gmail.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->company_id)->toBe($this->company->id)
        ->and($user->company_id)->not->toBe($anotherCompany->id);
});

test('only admin can create users', function () {
    foreach (['Manager', 'Employee'] as $role) {
        $user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => $role,
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/users', [
            'name' => 'Jane Doe',
            'email' => strtolower($role).'@gmail.com',
            'role' => 'Employee',
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'error',
                'message' => 'Forbidden',
            ]);
    }

    expect(User::whereIn('email', [
        'manager@gmail.com',
        'employee@gmail.com',
    ])->exists())->toBeFalse();
});
