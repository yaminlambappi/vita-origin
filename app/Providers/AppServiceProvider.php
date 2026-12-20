<?php

namespace App\Providers;

use App\Models\Bundle;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Support\Storage\GoogleCloudStorageFilesystem;
use App\View\Composers\StorefrontComposer;
use Carbon\CarbonImmutable;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use League\Flysystem\Filesystem;
use League\Flysystem\GoogleCloudStorage\GoogleCloudStorageAdapter;
use League\Flysystem\GoogleCloudStorage\UniformBucketLevelAccessVisibility;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request so shared storefront data is built once for all partials.
        $this->app->scoped(StorefrontComposer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Response::macro('success', function (array|object|null $data = null, string $message = 'Success', int|string $code = 200) {
            if (is_array($data) || is_object($data)) {
                $data = empty($data) ? null : $data;
            }

            if (! $data && $message === 'Success') {
                $message = 'No data found.';
            }

            return response()->json([
                'message' => $message,
                'data' => $data,
            ], intval($code));
        });

        Response::macro('error', function (string $message = 'Error', ?object $errors = null, int|string $code = 500) {
            $allowed_codes = [204, 400, 401, 403, 404, 405, 406, 408, 422, 429, 500, 501, 502, 503, 504, 505];

            if (! in_array($code, $allowed_codes)) {
                $code = 500;
                $message = 'Internal server error.';
            }

            if (is_object($errors) && method_exists($errors, 'isEmpty')) {
                $errors = $errors->isEmpty() ? null : $errors;
            }

            return response()->json([
                'message' => $message,
                'errors' => $errors,
            ], intval($code));
        });
        Model::preventLazyLoading(! app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());
        Model::preventAccessingMissingAttributes(! app()->isProduction());

        DB::prohibitDestructiveCommands(app()->isProduction());
        Date::use(CarbonImmutable::class);

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        Relation::morphMap([
            'product' => Product::class,
            'bundle' => Bundle::class,
            'category' => Category::class,
            'post' => Post::class,
            'order' => Order::class,
            'enquiry' => ContactEnquiry::class,
        ]);

        Password::defaults(fn () => app()->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()
            : Password::min(8));

        $this->registerGoogleCloudStorage();
        $this->registerGates();
        $this->registerRateLimiters();

        View::composer(['storefront.*', 'components.storefront.*'], StorefrontComposer::class);
    }

    private function registerGates(): void
    {
        Gate::before(function ($user, $ability) {
            return $user instanceof User && $user->hasPermission($ability) ? true : null;
        });

        // Log viewer and API docs are open locally; elsewhere only superusers may use them.
        Gate::define('viewLogViewer', fn (?User $user = null) => app()->environment('local') || (bool) $user?->is_superuser);
        Gate::define('viewApiDocs', fn (?User $user = null) => (bool) $user?->is_superuser);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinutes(10, 5)->by('contact:' . $request->ip()),
            Limit::perDay(30)->by('contact-day:' . $request->ip()),
        ]);

        RateLimiter::for('newsletter', fn (Request $request) => Limit::perMinute(5)->by('newsletter:' . $request->ip()));

        RateLimiter::for('customer-login', fn (Request $request) => [
            Limit::perMinute(5)->by('customer-login:' . $request->ip()),
            Limit::perHour(10)->by('customer-login-email:' . strtolower((string) $request->input('email'))),
        ]);

        RateLimiter::for('downloads', fn (Request $request) => Limit::perMinute(30)
            ->by('downloads:' . ($request->user('customer')?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(30)->by('checkout:' . $request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(300)->by('webhooks:' . $request->ip()));
    }

    private function registerGoogleCloudStorage(): void
    {
        Storage::extend('gcs', function ($app, array $config) {
            $client = new StorageClient(array_filter([
                'projectId' => $config['project_id'] ?? null,
                'keyFilePath' => $config['key_file_path'] ?? null,
            ]));

            $adapter = new GoogleCloudStorageAdapter(
                $client->bucket($config['bucket']),
                $config['path_prefix'] ?? '',
                new UniformBucketLevelAccessVisibility,
            );

            return new GoogleCloudStorageFilesystem(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
