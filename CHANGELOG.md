# Changelog

All Notable changes to `laravel-favorite` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](http://keepachangelog.com/) principles.

## v2.0.0 - unreleased

### Changed
- Requires PHP 8.2+ and Laravel 12 or 13 (`illuminate/database` and `illuminate/support`).
- The migration is an anonymous class with an `id`, a nullable `user_id` (big integer), a string
  `session_id` and a unique `(user_id, favoriteable)` key; publish it with `--tag=favorite-migrations`.
- Removed the unused config keys `lifetime` and `clean_only_sessions`.
- A user's favorites no longer depend on the session (they were only found in the session that added them).
- Methods return what they say: `addFavorite()`/`removeFavorite()` return `false` when there is no user and
  sessions are off; `toggleFavorite()` the new state. `User::addFavorite()`, `removeFavorite()` and
  `toggleFavorite()` return the result.

### Fixed
- `toggleFavorite()` never removed a favorite: `isFavorited()` read a relation loaded before the change.
  That also broke `favoritesCount` and `favoritedBy()` after a toggle.
- The config was never loaded (the code read `favorites`, the file is `favorite.php`, and it was neither
  merged nor publishable), so guest favorites (`sessions`) could not be turned on.
- The old migration made `session_id` an integer (session ids are 40-character strings) and `user_id`
  NOT NULL (no guest favorites).
- `favoritedBy()` failed for guest favorites; `User::favorite(Post::class)` ignored the morph map.
- `convertSessionToUserFavorites()` failed on the unique key when the user already had the favorite.
- Soft deleting a model deleted its favorites (now only a force delete does).

### Added
- Tests for all of the above and CI (PHP 8.2–8.5, Laravel 12/13).

## v1.3.0 - 2018-12-14

### Added
- Package Discovery

### Updated
- Included isFavorited method in README file

### Fixed
- Unit tests

## v1.2.0 - 2017-03-13

### Added
- Publish functionality for the migrations

### Fixed
- Favoriteability trait to return collection.



## v1.1.0 - 2017-01-06

### Added
- Testing functionality
- Favorite functionality to allow model acept the User model from the config file.

### Fixed
- Favoriteability trait to return data when is favorited.



## v1.0.0 - 2016-12-21

### Added
- Initial release



## NEXT - YYYY-MM-DD

### Added
- Nothing

### Deprecated
- Nothing

### Fixed
- Nothing

### Removed
- Nothing

### Security
- Nothing
