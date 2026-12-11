<?php

namespace App\Providers;

use App\Adapters\ElasticsearchAdapter;
use App\Contracts\ProgramStatusAutomationInterface;
use App\Contracts\SearchEngineInterface;
use App\Contracts\Storage\FileStorageInterface;
use App\Infrastructure\Storage\CloudinaryStorageProvider;
use App\Infrastructure\Storage\LocalStorageProvider;
use App\Repositories\AssistanceRepository;
use App\Repositories\Contracts\AssistanceRepositoryInterface;
use App\Services\Admin\CitizenSearchService;
use App\Services\Admin\ProgramStatusAutomation;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Storage driver: cloudinary by default; local disk when
        // FILE_STORAGE_DRIVER=local (CI/E2E without Cloudinary credentials).
        $this->app->bind(FileStorageInterface::class, function (): FileStorageInterface {
            return env('FILE_STORAGE_DRIVER', 'cloudinary') === 'local'
                ? new LocalStorageProvider
                : app(CloudinaryStorageProvider::class);
        });
        $this->app->bind(AssistanceRepositoryInterface::class, AssistanceRepository::class);
        $this->app->bind(SearchEngineInterface::class, ElasticsearchAdapter::class);
        $this->app->bind(ProgramStatusAutomationInterface::class, ProgramStatusAutomation::class);

        $this->app->singleton(CitizenSearchService::class);

        $this->app->singleton(Client::class, function ($app) {
            // Ambil data dari config (yang datanya ditarik dari .env)
            $host = config('services.elasticsearch.host', 'http://sabana_search:9200');
            $user = config('services.elasticsearch.username', 'elastic');
            $pass = config('services.elasticsearch.password');

            $builder = ClientBuilder::create()
                ->setHosts([$host]);

            // Hanya tambahkan auth jika password ada di config
            if ($pass) {
                $builder->setBasicAuthentication($user, $pass);
            }

            return $builder->build();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Boot once per worker (Octane-safe): surface a missing production
        // Sentry DSN in the logs instead of failing silently. The scheduled
        // health check enforces it as a hard failure.
        if (config('app.env') === 'production' && ! config('sentry.dsn')) {
            Log::warning('SENTRY_LARAVEL_DSN is not set in production; error reporting is disabled.');
        }

        RateLimiter::for('submissions', function (Request $request) {
            return Limit::perHour(3)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('registration', function (Request $request) {
            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perHour(30)->by($request->ip()),
            ];
        });
    }
}
