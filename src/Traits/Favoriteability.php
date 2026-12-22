<?php

namespace Stepanenko3\LaravelFavorite\Traits;

use Stepanenko3\LaravelFavorite\Models\Favorite;

/**
 * This file is part of Laravel Favorite,.
 *
 * @license MIT
 */
trait Favoriteability
{
    /**
     * Define a one-to-many relationship.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function favorites()
    {
        return $this->hasMany(Favorite::class, 'user_id');
    }

    /**
     * Return a collection with the User favorited Model.
     * The Model needs to have the Favoriteable trait.
     *
     * @param $class *** Accepts for example: Post::class or 'App\Post' ****
     *
     * @return Collection
     */
    public function favorite($class)
    {
        return $this->favorites()
            ->where('favoriteable_type', (new $class())->getMorphClass())
            ->with('favoriteable')
            ->get()
            ->mapWithKeys(function ($item) {
                if (isset($item['favoriteable'])) {
                    return [$item['favoriteable']->getKey() => $item['favoriteable']];
                }

                return [];
            });
    }

    /**
     * Add the object to the User favorites.
     * The Model needs to have the Favoriteable trai.
     *
     * @param object $object
     */
    public function addFavorite($object)
    {
        return $object->addFavorite($this->getKey());
    }

    /**
     * Remove the Object from the user favorites.
     * The Model needs to have the Favoriteable trai.
     *
     * @param object $object
     */
    public function removeFavorite($object)
    {
        return $object->removeFavorite($this->getKey());
    }

    /**
     * Toggle the favorite status from this Object from the user favorites.
     * The Model needs to have the Favoriteable trai.
     *
     * @param object $object
     */
    public function toggleFavorite($object)
    {
        return $object->toggleFavorite($this->getKey());
    }

    /**
     * Check if the user has favorited this Object
     * The Model needs to have the Favoriteable trai.
     *
     * @param object $object
     *
     * @return bool
     */
    public function isFavorited($object)
    {
        return $object->isFavorited($this->getKey());
    }

    /**
     * Check if the user has favorited this Object
     * The Model needs to have the Favoriteable trai.
     *
     * @param object $object
     *
     * @return bool
     */
    public function hasFavorited($object)
    {
        return $object->isFavorited($this->getKey());
    }

    public function convertSessionToUserFavorites($sessionId): void
    {
        app(\Stepanenko3\LaravelFavorite\Favorite::class)->convertSessionToUserFavorites($sessionId, $this->getKey());
    }
}
