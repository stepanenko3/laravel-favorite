<?php

namespace Stepanenko3\LaravelFavorite;

use Illuminate\Support\ServiceProvider;

class FavoriteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/favorite.php', 'favorite');
    }

    public function boot(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/favorite.php' => config_path('favorite.php'),
        ], ['favorite-config', 'config']);

        $this->publishesMigrations([
            __DIR__ . '/../migrations/create_favorites_table.php' => database_path('migrations/create_favorites_table.php'),
        ], ['favorite-migrations', 'migrations']);
    }
}
