<?php

namespace Stepanenko3\LaravelFavorite\Test;

use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\LaravelFavorite\Test\Models\Article;
use Stepanenko3\LaravelFavorite\Test\Models\Post;
use Stepanenko3\LaravelFavorite\Test\Models\User;

class FavoriteModelTest extends TestCase
{
    #[Test]
    public function models_can_add_to_favorites_with_auth_user(): void
    {
        $article = Article::first();
        $user = User::first();
        $this->be($user);

        $article->addFavorite();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'favoriteable_id' => $article->id,
            'favoriteable_type' => $article::class,
        ]);

        $this->assertTrue($article->isFavorited());
    }

    #[Test]
    public function models_can_remove_from_favorites_with_auth_user(): void
    {
        $article = Article::first();
        $user = User::first();
        $this->be($user);

        $article->removeFavorite();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'favoriteable_id' => $article->id,
            'favoriteable_type' => $article::class,
        ]);

        $this->assertFalse($article->isFavorited());
    }

    #[Test]
    public function models_can_toggle_their_favorite_status_with_auth_user(): void
    {
        $article = Article::first();
        $user = User::first();
        $this->be($user);

        $article->toggleFavorite();

        $this->assertTrue($article->isFavorited());

        $article->toggleFavorite();

        $this->assertFalse($article->isFavorited());
    }

    #[Test]
    public function models_can_add_to_favorites_without_the_auth_user(): void
    {
        $post = Post::first();
        $post->addFavorite(2);

        $this->assertDatabaseHas('favorites', [
            'user_id' => 2,
            'favoriteable_id' => $post->id,
            'favoriteable_type' => $post::class,
        ]);

        $this->assertTrue($post->isFavorited(2));
    }

    #[Test]
    public function models_can_remove_from_favorites_without_the_auth_user(): void
    {
        $post = Post::first();
        $post->removeFavorite(2);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => 2,
            'favoriteable_id' => $post->id,
            'favoriteable_type' => $post::class,
        ]);

        $this->assertFalse($post->isFavorited(2));
    }

    #[Test]
    public function models_can_toggle_their_favorite_status_without_the_auth_user(): void
    {
        $post = Post::first();
        $post->toggleFavorite(2);

        $this->assertTrue($post->isFavorited(2));

        $post->toggleFavorite(2);

        $this->assertFalse($post->isFavorited(2));
    }

    #[Test]
    public function user_model_can_add_to_favorites_other_models(): void
    {
        $user = User::first();
        $article = Article::first();

        $user->addFavorite($article);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'favoriteable_id' => $article->id,
            'favoriteable_type' => $article::class,
        ]);

        $this->assertTrue($user->hasFavorited($article));
    }

    #[Test]
    public function user_model_can_remove_from_favorites_another_models(): void
    {
        $user = User::first();
        $article = Article::first();

        $user->removeFavorite($article);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'favoriteable_id' => $article->id,
            'favoriteable_type' => $article::class,
        ]);

        $this->assertFalse($user->isFavorited($article));
    }

    #[Test]
    public function user_model_can_toggle_his_favorite_models(): void
    {
        $user = User::first();
        $article = Article::first();

        $user->toggleFavorite($article);

        $this->assertTrue($user->hasFavorited($article));

        $user->toggleFavorite($article);

        $this->assertFalse($user->isFavorited($article));
    }

    #[Test]
    public function a_user_can_return_his_favorited_models(): void
    {
        $user = User::first();

        $article1 = Article::find(1);
        $article2 = Article::find(2);
        $article3 = Article::find(3);

        $post1 = Post::find(1);
        $post2 = Post::find(2);

        $user->addFavorite($article1);
        $user->addFavorite($article2);
        $user->addFavorite($article3);

        $user->addFavorite($post1);
        $user->addFavorite($post2);

        $this->assertEquals(3, $user->favorite(Article::class)->count());
        $this->assertEquals(2, $user->favorite(Post::class)->count());

        $user->removeFavorite($article1);
        $user->removeFavorite($article2);
        $user->removeFavorite($article3);

        $user->removeFavorite($post1);
        $user->removeFavorite($post2);

        $this->assertEquals(0, $user->favorite(Article::class)->count());
        $this->assertEquals(0, $user->favorite(Post::class)->count());
    }

    #[Test]
    public function a_model_knows_how_many_users_have_favorited_him(): void
    {
        $article = Article::first();

        $article->toggleFavorite(1);
        $article->toggleFavorite(2);
        $article->toggleFavorite(3);

        $this->assertEquals(3, $article->favoritesCount());

        $article->toggleFavorite(1);
        $article->toggleFavorite(2);
        $article->toggleFavorite(3);

        $this->assertEquals(0, $article->favoritesCount());
    }

    #[Test]
    public function a_model_knows_which_users_have_favorited_him(): void
    {
        $article = Article::first();

        $article->toggleFavorite(1);
        $article->toggleFavorite(2);
        $article->toggleFavorite(3);

        $this->assertEquals(3, $article->favoritedBy()->count());

        $article->toggleFavorite(1);
        $article->toggleFavorite(2);
        $article->toggleFavorite(3);

        $this->assertEquals(0, $article->favoritedBy()->count());
    }

    #[Test]
    public function a_user_not_return_favorites_deleteds(): void
    {
        $user = User::first();

        $article1 = Article::find(1);
        $article2 = Article::find(2);

        $user->addFavorite($article1);
        $user->addFavorite($article2);

        $article1->delete();

        $this->assertEquals(1, $user->favorite(Article::class)->count());
    }

    #[Test]
    public function a_model_delete_favorites_on_deleted_observer(): void
    {
        $user = User::find(1);
        $user2 = User::find(2);

        $article = Article::first();

        $user->addFavorite($article);
        $user2->addFavorite($article);

        $this->assertDatabaseHas(
            'favorites',
            [
                'user_id' => $user->id,
                'favoriteable_id' => $article->id,
                'favoriteable_type' => $article::class,
            ]
        );

        $this->assertDatabaseHas(
            'favorites',
            [
                'user_id' => $user2->id,
                'favoriteable_id' => $article->id,
                'favoriteable_type' => $article::class,
            ]
        );

        $article->delete();

        $this->assertDatabaseMissing(
            'favorites',
            [
                'user_id' => $user->id,
                'favoriteable_id' => $article->id,
                'favoriteable_type' => $article::class,
            ]
        );

        $this->assertDatabaseMissing(
            'favorites',
            [
                'user_id' => $user2->id,
                'favoriteable_id' => $article->id,
                'favoriteable_type' => $article::class,
            ]
        );
    }
}
