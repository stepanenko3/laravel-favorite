<?php

namespace Stepanenko3\LaravelFavorite;

use Stepanenko3\LaravelFavorite\Models\Favorite as FavoriteModel;

class Favorite
{
    /**
     * Give the favorites a guest made in this session to the user (after login).
     */
    public function convertSessionToUserFavorites(string $sessionId, int | string $userId): void
    {
        if (!config('favorite.sessions')) {
            return;
        }

        $favorites = FavoriteModel::query()
            ->where('session_id', $sessionId)
            ->whereNull('user_id')
            ->get();

        foreach ($favorites as $favorite) {
            $alreadyFavorited = FavoriteModel::query()
                ->where('user_id', $userId)
                ->where('favoriteable_type', $favorite->favoriteable_type)
                ->where('favoriteable_id', $favorite->favoriteable_id)
                ->exists();

            // The user already had it: keep one row (user_id + model is unique).
            $alreadyFavorited
                ? $favorite->delete()
                : $favorite->update(['user_id' => $userId]);
        }
    }
}
