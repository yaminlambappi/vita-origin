<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('api login returns a token', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'userid' => $user->userid,
        'password' => 'password',
        'device_data' => 'phpunit',
    ])
        ->assertOk()
        ->assertJsonStructure(['message', 'data' => ['user', 'token']]);
});

test('api login rejects wrong password', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'userid' => $user->userid,
        'password' => 'wrong-password',
        'device_data' => 'phpunit',
    ])->assertStatus(401);
});

test('api login rejects inactive users', function () {
    $user = User::factory()->create(['is_active' => 0]);

    $this->postJson('/api/login', [
        'userid' => $user->userid,
        'password' => 'password',
        'device_data' => 'phpunit',
    ])->assertStatus(401);
});

test('api profile can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/profile/update', ['phone' => '01711111111', 'address' => 'Dhaka'])
        ->assertOk()
        ->assertJson(['message' => 'Profile updated successfully.']);

    expect($user->refresh()->phone)->toBe('01711111111');
});

test('api password can be changed', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/change-password', [
            'old_password' => 'password',
            'new_password' => 'new-secret',
            'confirm_new_password' => 'new-secret',
        ])
        ->assertOk();

    expect(Hash::check('new-secret', $user->refresh()->password))->toBeTrue();
});
