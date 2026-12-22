<?php

namespace Stepanenko3\LaravelFavorite\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Stepanenko3\LaravelFavorite\Models\Favorite;

trait Favoriteable
{
    public static function bootFavoriteable(): void
    {
        static::deleted(function ($model): void {
            // A soft deleted model keeps its favorites, so they come back on restore.
            if (method_exists($model, 'isForceDeleting') && !$model->isForceDeleting()) {
                return;
            }

            $model->favorites()->delete();
        });
    }

    public function favorites(): MorphMany
    {
        return $this->morphMany(Favorite::class, 'favoriteable');
    }

    /**
     * Add to the favorites of the user (by default the logged in one), or of the guest's session
     * when config favorite.sessions is on. Returns false when there is neither.
     *
     * @param null|mixed $user_id
     */
    public function addFavorite($user_id = null): bool
    {
        $owner = $this->favoriteOwner($user_id);

        if ($owner === null) {
            return false;
        }

        if (!$this->ownedFavorites($owner)->exists()) {
            $this->favorites()->create([
                'user_id' => $owner['user_id'],
                'session_id' => Session::getId(),
            ]);
        }

        $this->unsetRelation('favorites');

        return true;
    }

    public function removeFavorite($user_id = null): bool
    {
        $owner = $this->favoriteOwner($user_id);

        if ($owner === null) {
            return false;
        }

        $this->ownedFavorites($owner)->delete();

        $this->unsetRelation('favorites');

        return true;
    }

    /**
     * Returns the new state: true when the model is now a favorite.
     *
     * @param null|mixed $user_id
     */
    public function toggleFavorite($user_id = null): bool
    {
        if ($this->isFavorited($user_id)) {
            $this->removeFavorite($user_id);

            return false;
        }

        return $this->addFavorite($user_id);
    }

    public function isFavorited($user_id = null): bool
    {
        $owner = $this->favoriteOwner($user_id);

        if ($owner === null) {
            return false;
        }

        // Eager loaded (with('favorites')): no query per model.
        if ($this->relationLoaded('favorites')) {
            return $this->favorites->contains(
                fn (Favorite $favorite): bool => $owner['user_id'] !== null
                    ? $favorite->user_id == $owner['user_id']
                    : $favorite->user_id === null && $favorite->session_id === $owner['session_id'],
            );
        }

        return $this->ownedFavorites($owner)->exists();
    }

    /**
     * The users who favorited the model, keyed by id (guests are left out).
     */
    public function favoritedBy(): Collection
    {
        return $this->favorites()
            ->whereNotNull('user_id')
            ->with('user')
            ->get()
            ->filter(fn (Favorite $favorite): bool => $favorite->user !== null)
            ->mapWithKeys(fn (Favorite $favorite): array => [$favorite->user->getKey() => $favorite->user]);
    }

    public function getFavoritesCountAttribute(): int
    {
        return $this->favorites()->count();
    }

    public function favoritesCount(): int
    {
        return $this->favoritesCount;
    }

    /**
     * @param mixed $user_id
     *
     * @return null|array{user_id: null|int|string, session_id: null|string}
     */
    protected function favoriteOwner($user_id): ?array
    {
        $user_id ??= Auth::id();

        if ($user_id !== null) {
            return ['user_id' => $user_id, 'session_id' => null];
        }

        if (config('favorite.sessions') && Session::getId()) {
            return ['user_id' => null, 'session_id' => Session::getId()];
        }

        return null;
    }

    protected function ownedFavorites(array $owner): MorphMany
    {
        // A user's favorite is theirs in every session; a guest's only in its own session.
        return $owner['user_id'] !== null
            ? $this->favorites()->where('user_id', $owner['user_id'])
            : $this->favorites()->whereNull('user_id')->where('session_id', $owner['session_id']);
    }
}
