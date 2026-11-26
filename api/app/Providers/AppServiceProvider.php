<?php

namespace App\Providers;

use App\Services\Identification\HttpInsectIdentifier;
use App\Services\Identification\InsectIdentifier;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InsectIdentifier::class, fn ($app) => new HttpInsectIdentifier(
            $app->make(Factory::class),
            config('services.identifier.url'),
            (string) config('services.identifier.token'),
            config('services.identifier.timeout'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            // Lets `composer dev` raise the upload limit (see php/uploads.ini).
            ServeCommand::$passthroughVariables[] = 'PHP_INI_SCAN_DIR';

            // This is an API only; the frontend has its own Vite.
            DevCommands::except('vite');
        }
    }
}
