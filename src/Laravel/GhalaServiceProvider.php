<?php

declare(strict_types=1);

namespace Ghala\Laravel;

use Ghala\Ghala;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the client as a singleton and the `Ghala` facade. Laravel finds this provider by itself.
 * Put GHALA_KEY in .env. To change the options, run: php artisan vendor:publish --tag=ghala-config
 */
class GhalaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/ghala.php', 'ghala');

        $this->app->singleton(Ghala::class, function ($app): Ghala {
            $config = $app['config'];
            // services.ghala is read too, so a key kept in config/services.php works.
            $key = $config->get('ghala.key') ?: $config->get('services.ghala.key');
            $options = array_filter([
                'base_url' => $config->get('ghala.base_url') ?: $config->get('services.ghala.base_url'),
                'timeout' => $config->get('ghala.timeout'),
                'max_retries' => $config->get('ghala.max_retries'),
            ], static fn ($value): bool => $value !== null && $value !== '');

            return new Ghala($key ?: null, $options);
        });

        $this->app->alias(Ghala::class, 'ghala');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../../config/ghala.php' => $this->app->configPath('ghala.php')], 'ghala-config');
        }
    }

    /** @return list<string> */
    public function provides(): array
    {
        return [Ghala::class, 'ghala'];
    }
}
