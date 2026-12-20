<?php

namespace App\Services;

use App\Attributes\PermissionAttr;
use App\Models\Permission;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;

class PermissionSyncService
{
    /**
     * Controller namespaces (relative to App\Http\Controllers) that never need a permission row.
     */
    private const EXCLUDED_PREFIXES = ['Auth', 'AdminConsole', 'Api', 'Dashboard', 'Storefront', 'Webhooks'];

    /**
     * Create a permission for every routed controller action that doesn't have one yet.
     *
     * @return int Number of permissions created
     */
    public function syncFromRoutes(): int
    {
        $saved_permissions = Permission::withTrashed()->pluck('name')->all();
        $permissions = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $action = $route->getAction('controller');

            if (! is_string($action) || ! Str::startsWith($action, 'App\\Http\\Controllers\\')) {
                continue;
            }

            [$class_name, $method_name] = array_pad(explode('@', $action), 2, null);

            if (! $method_name || ! class_exists($class_name) || ! method_exists($class_name, $method_name)) {
                continue;
            }

            $action_name = Str::after($action, 'App\\Http\\Controllers\\');

            if (Str::startsWith($action_name, self::EXCLUDED_PREFIXES)
                || in_array($action_name, $saved_permissions)
                || array_key_exists($action_name, $permissions)) {
                continue;
            }

            $permissions[$action_name] = [
                'name' => $action_name,
                'slug' => self::slug($action_name),
                'controller' => Str::before($action_name, '@'),
                'description' => self::description($class_name, $method_name),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($permissions) {
            Permission::insert(array_values($permissions));
        }

        return count($permissions);
    }

    /**
     * Create or refresh a permission for every public method of the given controller.
     */
    public function syncController(string $controller_name): void
    {
        $class_name = 'App\\Http\\Controllers\\' . $controller_name;

        $methods = collect((new ReflectionClass($class_name))->getMethods(ReflectionMethod::IS_PUBLIC))
            ->filter(fn (ReflectionMethod $method) => $method->class === $class_name && ! $method->isConstructor() && ! $method->isStatic())
            ->map(fn (ReflectionMethod $method) => $method->name);

        foreach ($methods as $method_name) {
            $name = "{$controller_name}@{$method_name}";

            Permission::withTrashed()->updateOrCreate(['name' => $name], [
                'slug' => self::slug($name),
                'controller' => $controller_name,
                'description' => self::description($class_name, $method_name),
            ]);
        }
    }

    /**
     * e.g. `Reports\SalesController@index` becomes `reports/sales_controller@index`
     */
    public static function slug(string $action_name): string
    {
        $slug = Str::snake(Str::replace('\\', ':', $action_name));

        return preg_replace('/:_/', '/', $slug);
    }

    private static function description(string $class_name, string $method_name): ?string
    {
        $attributes = (new ReflectionMethod($class_name, $method_name))->getAttributes(PermissionAttr::class);

        return $attributes ? $attributes[0]->newInstance()->description : null;
    }
}
