<?php

use App\Models\Role;
use Database\Seeders\DatabaseSeeder;

it('seeds beverage operations roles from the assumed matrix', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Role::pluck('slug')->all())->toContain(
        'procurement',
        'warehouse',
        'qa_analyst',
        'qa_approver',
        'sales',
        'finance',
        'auditor',
    );

    $approver = Role::where('slug', 'qa_approver')->firstOrFail();
    expect($approver->permissions()->where('name', 'like', 'Operations\\\\LotController@%')->count())->toBeGreaterThan(0);

    $analyst = Role::where('slug', 'qa_analyst')->firstOrFail();
    expect($analyst->permissions()->where('name', 'Operations\\LotController@release')->exists())->toBeFalse();
});
