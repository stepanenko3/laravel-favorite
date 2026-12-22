<?php

namespace Stepanenko3\LaravelFavorite\Test;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Session;
use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\LaravelFavorite\Test\Models\Article;
use Stepanenko3\LaravelFavorite\Test\Models\Photo;
use Stepanenko3\LaravelFavorite\Test\Models\User;

class SessionsAndEdgeCasesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['session']->setId(str_repeat('a', 40));
        $this->app['session']->start();
    }

    #[Test]
    public function the_package_config_is_loaded(): void
    {
        $this->assertFalse(config('favorite.sessions'));
    }

    #[Test]
    public function a_users_favorite_does_not_depend_on_the_session(): void
    {
        $article = Article::first();
        $article->addFavorite(1);

        Session::setId(str_repeat('b', 40));

        $this->assertTrue($article->isFavorited(1));
        $this->assertTrue($article->removeFavorite(1));
        $this->assertFalse($article->isFavorited(1));
        $this->assertDatabaseCount('favorites', 0);
    }

    #[Test]
    public function a_guest_needs_sessions_to_be_on(): void
    {
        $article = Article::first();

        $this->assertFalse($article->addFavorite());
        $this->assertFalse($article->isFavorited());
        $this->assertDatabaseCount('favorites', 0);

        config(['favorite.sessions' => true]);

        $this->assertTrue($article->toggleFavorite());
        $this->assertTrue($article->isFavorited());
        $this->assertDatabaseHas('favorites', ['user_id' => null, 'session_id' => str_repeat('a', 40)]);

        Session::setId(str_repeat('b', 40));
        $this->assertFalse($article->isFavorited(), 'another guest');
        $this->assertFalse($article->isFavorited(1), 'a user');
    }

    #[Test]
    public function a_guests_favorites_go_to_the_user_after_login(): void
    {
        config(['favorite.sessions' => true]);

        [$first, $second] = [Article::find(1), Article::find(2)];
        $first->addFavorite();
        $second->addFavorite();
        $second->addFavorite(1);

        User::find(1)->convertSessionToUserFavorites(Session::getId());

        $this->assertSame([1, 2], User::find(1)->favorite(Article::class)->keys()->sort()->values()->all());
        $this->assertDatabaseCount('favorites', 2);
        $this->assertDatabaseMissing('favorites', ['user_id' => null]);
    }

    #[Test]
    public function an_eager_loaded_relation_is_used_and_kept_up_to_date(): void
    {
        Article::first()->addFavorite(1);

        $article = Article::with('favorites')->first();

        $this->assertTrue($article->isFavorited(1));
        $this->assertFalse($article->isFavorited(2));

        $this->assertFalse($article->toggleFavorite(1));
        $this->assertFalse($article->isFavorited(1));
        $this->assertTrue($article->toggleFavorite(1));
        $this->assertTrue($article->isFavorited(1));
    }

    #[Test]
    public function favorited_by_leaves_guests_out(): void
    {
        config(['favorite.sessions' => true]);

        $article = Article::first();
        $article->addFavorite();
        $article->addFavorite(3);

        $this->assertSame([3], $article->favoritedBy()->keys()->all());
        $this->assertSame(2, $article->favoritesCount());
    }

    #[Test]
    public function the_morph_map_is_respected(): void
    {
        Relation::morphMap(['article' => Article::class]);

        try {
            $user = User::first();
            $user->addFavorite(Article::find(4));

            $this->assertDatabaseHas('favorites', ['favoriteable_type' => 'article']);
            $this->assertSame([4], $user->favorite(Article::class)->keys()->all());
        } finally {
            Relation::morphMap([], false);
        }
    }

    #[Test]
    public function soft_deleting_keeps_the_favorites_and_force_deleting_removes_them(): void
    {
        $photo = Photo::first();
        $photo->addFavorite(1);

        $photo->delete();
        $this->assertDatabaseCount('favorites', 1);

        $photo->restore();
        $this->assertTrue($photo->isFavorited(1));

        $photo->forceDelete();
        $this->assertDatabaseCount('favorites', 0);
    }
}
