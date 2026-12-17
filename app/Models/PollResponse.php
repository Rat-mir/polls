<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollResponse extends Model
{
    protected $table = 'responses';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['excluded' => 'boolean', 'suspicious' => 'boolean'];
    }

    public function answers()
    {
        return $this->hasMany(Answer::class, 'response_id');
    }

    public function link()
    {
        return $this->belongsTo(ShortLink::class, 'short_link_id')->withTrashed();
    }
}
