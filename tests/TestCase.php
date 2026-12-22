<?php

namespace Stepanenko3\LaravelFavorite\Test;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Stepanenko3\LaravelFavorite\FavoriteServiceProvider;
use Stepanenko3\LaravelFavorite\Test\Models\Article;
use Stepanenko3\LaravelFavorite\Test\Models\Post;
use Stepanenko3\LaravelFavorite\Test\Models\User;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [FavoriteServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
    }

    protected function defineDatabaseMigrations(): void
    {
        // The migration the package publishes.
        (require __DIR__ . '/../migrations/create_favorites_table.php')->up();

        foreach (['articles', 'posts', 'users'] as $table) {
            Schema::create($table, function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        foreach ([Article::class, Post::class, User::class] as $model) {
            foreach (range(1, 10) as $index) {
                $model::create(['name' => "name {$index}"]);
            }
        }
    }
}
