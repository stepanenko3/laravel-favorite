<?php

namespace Stepanenko3\LaravelFavorite\Test\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stepanenko3\LaravelFavorite\Traits\Favoriteable;

class Photo extends Model
{
    use Favoriteable;
    use SoftDeletes;

    protected $table = 'posts';

    protected $guarded = [];
}
