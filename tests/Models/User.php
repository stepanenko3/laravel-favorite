<?php

namespace Stepanenko3\LaravelFavorite\Test\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Stepanenko3\LaravelFavorite\Traits\Favoriteability;

class User extends Authenticatable
{
    use Favoriteability;

    protected $table = 'users';

    protected $guarded = [];
}
