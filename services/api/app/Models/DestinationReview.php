<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DestinationReview extends Model
{
    use SoftDeletes;

    protected $fillable = ['rating', 'body'];

    protected $hidden = ['user_id', 'moderation_reason', 'deleted_at'];
}
