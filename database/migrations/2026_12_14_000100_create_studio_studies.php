<?php

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StudioStudy;
use App\Services\PermissionSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONTROLLER = 'Agency\StudioStudyController';

    public function up(): void
    {
        Schema::create('studio_studies', function (Blueprint $table) {
            $table->id();
            $table->string('title', 1500)->nullable();
            $table->string('caption', 1500)->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->string('image_source', 30)->default('image');
            $table->string('image_path')->nullable();
            $table->string('image_url', 1500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'sort_order']);
        });

        $sections = json_decode(DB::table('studio_settings')->orderBy('id')->value('page_sections') ?? '{}', true);
        foreach (array_values($sections['studies'] ?? []) as $position => $card) {
            if (filled($card['image'] ?? null)) {
                StudioStudy::fromLegacy($card, $position)->save();
            }
        }

        app(PermissionSyncService::class)->syncController(self::CONTROLLER);
        $role = Role::where('slug', 'admin')->first();
        $role?->permissions()->syncWithoutDetaching(Permission::where('controller', self::CONTROLLER)->pluck('id'));
        if ($role) {
            Cache::forget(Role::permissionsCacheKey($role->id));
        }

        $studio = Menu::where('title', 'Studio')->whereNull('parent_menu_id')->first();
        if ($studio) {
            $menu = Menu::firstOrCreate(['route_name' => 'studio-studies.index', 'parent_menu_id' => $studio->id], [
                'title' => 'Studio Studies', 'menu_order' => 10, 'is_active' => 1,
            ]);
            $role?->menus()->syncWithoutDetaching([$menu->id]);
        }
    }

    public function down(): void
    {
        $menus = Menu::withTrashed()->where('route_name', 'studio-studies.index');
        $permissions = Permission::withTrashed()->where('controller', self::CONTROLLER);
        DB::table('menu_role')->whereIn('menu_id', (clone $menus)->select('id'))->delete();
        $grants = DB::table('permission_role')->whereIn('permission_id', (clone $permissions)->select('id'));
        $roles = (clone $grants)->distinct()->pluck('role_id');
        $grants->delete();
        foreach ($roles as $roleId) {
            Cache::forget(Role::permissionsCacheKey($roleId));
        }
        $menus->forceDelete();
        $permissions->forceDelete();
        Schema::dropIfExists('studio_studies');
    }
};
