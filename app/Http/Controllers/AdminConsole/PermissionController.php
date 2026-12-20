<?php

namespace App\Http\Controllers\AdminConsole;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\PermissionSyncService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::latest('id')->get();

        $permissions_not_exist = [];
        foreach ($permissions as $permission) {
            $controller_name = "App\\Http\\Controllers\\{$permission->controller}";
            if (! class_exists($controller_name)) {
                $permissions_not_exist[] = $permission;
            }
        }

        return view('admin-console.permissions.index', compact('permissions', 'permissions_not_exist'));
    }

    public function syncPermissions(PermissionSyncService $permissionSyncService)
    {
        try {
            $count = $permissionSyncService->syncFromRoutes();
            flash()->success("Successfully synced permissions ({$count} new)");
        } catch (\Throwable $th) {
            flash()->error($th->getMessage());
        }

        return back();
    }

    public function sync_controller_permissions(Permission $permission, PermissionSyncService $permissionSyncService)
    {
        $permissionSyncService->syncController($permission->controller ?: $permission->controller_name);

        return back()->withSuccess('Controller permission synced successfully');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'string|required|max:100',
            'is_active' => 'required|integer|in:1,0',
        ]);

        try {
            $validated['slug'] = Str::slug($validated['name']);
            Permission::create($validated);

            return back()->withSuccess('Permission saved successfully');
        } catch (Exception $e) {
            return back()->withError('Permission save failed');
        }
    }

    public function update(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name' => 'string|required|max:100',
            'is_active' => 'required|integer|in:1,0',
        ]);

        try {
            Permission::where('id', $permission->id)->update($validated);

            return back()->withSuccess('Permission updated successfully');
        } catch (Exception $e) {
            return back()->withError('Permission update failed');
        }
    }

    public function destroy(Permission $permission)
    {
        try {
            $permission->delete();

            return back()->withSuccess('Permission deleted successfully');
        } catch (Exception $e) {
            return back()->withError('Permission delete failed');
        }
    }

    public function destroy_not_exists(Permission $permission)
    {
        try {
            DB::transaction(function () use ($permission) {
                DB::table('permission_role')->where('permission_id', $permission->id)->delete();

                $permission->forceDelete();
            });

            return back()->withSuccess('Permission deleted successfully');
        } catch (Exception $e) {
            return back()->withError('Permission delete failed');
        }
    }
}
