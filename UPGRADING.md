# Upgrading

## To 2.0.0

- PHP 8.2+ and Laravel 12 or 13 are required.
- The config is now read from `config/favorite.php` (`php artisan vendor:publish --tag=favorite-config`).
- Your existing `favorites` table keeps working for users. For guest favorites, or on MySQL/PostgreSQL where
  a session id never fit in the integer `session_id`, change the columns in a migration of your own:

  ```php
  Schema::table('favorites', function (Blueprint $table) {
      $table->unsignedBigInteger('user_id')->nullable()->change();
      $table->string('session_id')->nullable()->change();
  });
  ```

  (The old composite primary key on `user_id` does not allow a null `user_id`: drop it and add
  `$table->id()` and `$table->unique(['user_id', 'favoriteable_type', 'favoriteable_id'])` if you need guests.)
- Favorites added by a user in another session are now found (before they were invisible outside it).
