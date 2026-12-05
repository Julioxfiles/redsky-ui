<?php
declare(strict_types=1);

namespace App\Providers;

use App\Support\ApiClient;
use RedSky\Framework\Providers\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application-specific services.
     *
     * @return void
     */
    public function register(): void
    {
        /*
         * Application specific bindings.
         *
         * This provider is responsible only for
         * services created by the redsky-ui application.
         *
         * Examples:
         *
         * - User services
         * - Authentication services
         * - Application workflows
         * - Business UI services
         *
         * Core packages are registered separately:
         *
         * - redsky-framework
         * - redsky-view
         * - redsky-bootstrap
         */

        app()->container()->singleton(
            ApiClient::class,
            fn ($container): ApiClient => new ApiClient(
                baseUrl: (string) env('API_BASE_URL', ''),
                timeout: (int) env('API_TIMEOUT', 10)
            )
        );
    }

    /**
     * Bootstrap application services.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }
}
