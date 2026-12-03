<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaAsset extends Model
{
    use SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['request_id', 'user_id'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    public function key(string $variant): string
    {
        return 'media/'.$this->id.'/'.$variant;
    }
}
