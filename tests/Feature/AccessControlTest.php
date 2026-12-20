<?php

use App\Models\Faq;
use App\Models\Page;
use App\Models\Permission;
use App\Models\PortfolioProfile;
use App\Models\Role;
use App\Models\Service;
use App\Models\StudioOffer;
use App\Models\StudioSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function userWithRole(string $slug): array
{
    $role = Role::where('slug', $slug)->firstOrFail();
    $user = User::factory()->create(['primary_role_id' => $role->id]);
    $user->roles()->attach($role->id, ['is_primary' => 1]);

    return [$user->fresh(), $role];
}

test('seeder creates roles, menus, permissions and the superadmin', function () {
    expect(Role::pluck('slug')->all())->toContain('admin', 'user')
        ->and(Permission::where('name', 'UserController@index')->exists())->toBeTrue()
        ->and(User::where('userid', 'superadmin')->value('is_superuser'))->toBe(1);
});

test('the launch seeder publishes a complete storefront and preserves later admin settings', function () {
    expect(Service::published()->count())->toBe(9)
        ->and(StudioOffer::query()->where('is_published', true)->count())->toBe(5)
        ->and(Faq::published()->count())->toBe(5)
        ->and(Page::published()->count())->toBe(8)
        ->and(PortfolioProfile::current()->is_published)->toBeTrue();

    $this->get('/')->assertOk()
        ->assertSee('data-service-slider', false)
        ->assertSee('data-offer-carousel', false)
        ->assertSee('data-hero-video', false);
    $this->get('/portfolio')->assertOk();

    StudioSetting::current()->update(['hero_title' => 'Studio updated in admin']);
    $service = Service::query()->where('slug', 'ai-chat-agent')->sole();
    $service->update(['name' => 'Updated service', 'starting_price' => 321, 'managed_by' => 'admin']);
    Faq::query()->where('slug', 'when-do-i-pay')->delete();
    $admin = User::query()->where('userid', 'superadmin')->sole();
    $password = $admin->password;
    config(['app.superadmin.password' => 'a-different-bootstrap-password']);
    $this->seed(DatabaseSeeder::class);

    expect(StudioSetting::current()->hero_title)->toBe('Studio updated in admin')
        ->and($service->refresh()->name)->toBe('Updated service')
        ->and((int) $service->starting_price)->toBe(321)
        ->and(Faq::query()->where('slug', 'when-do-i-pay')->exists())->toBeFalse()
        ->and($admin->refresh()->password)->toBe($password);
});

test('superuser can access users and admin console', function () {
    $admin = User::where('userid', 'superadmin')->first();

    $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/console/menus')->assertOk();
});

test('role permissions control access to pages', function () {
    [$user, $role] = userWithRole('user');

    $this->actingAs($user)->withSession(['role' => $role])->get('/admin/dashboard')->assertOk();
    $this->actingAs($user)->withSession(['role' => $role])->get('/admin/users')->assertStatus(401);

    $admin = User::where('userid', 'superadmin')->first();
    $this->actingAs($admin)->put("/admin/console/user-roles/{$role->id}/update-permissions", [
        'role_permissions' => [Permission::where('name', 'UserController@index')->value('id')],
    ]);

    $this->actingAs($user)->withSession(['role' => $role])->get('/admin/users')->assertOk();
});

test('non admin roles cannot open the admin console', function () {
    [$user, $role] = userWithRole('user');
    $role->permissions()->attach(Permission::pluck('id'));
    $role->refresh();

    $this->actingAs($user)->withSession(['role' => $role])->get('/admin/console/menus')->assertStatus(401);
});

test('admin can create a user with the default password', function () {
    $admin = User::where('userid', 'superadmin')->first();

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Jane Doe',
        'designation' => 'Engineer',
        'userid' => 'jane01',
        'phone' => '01700000000',
        'primary_role_id' => Role::where('slug', 'user')->value('id'),
        'dob' => '1995-01-01',
        'email' => 'jane@example.com',
        'gender' => 2,
    ])->assertRedirect('/admin/users');

    $user = User::where('userid', 'jane01')->firstOrFail();
    expect(Hash::check(config('app.user_default_password'), $user->password))->toBeTrue()
        ->and($user->roles()->wherePivot('is_primary', 1)->exists())->toBeTrue();
});
