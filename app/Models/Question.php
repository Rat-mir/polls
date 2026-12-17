<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = ['poll_id', 'type', 'text', 'required', 'position', 'min_choices', 'max_choices', 'scale_max'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    public function options()
    {
        return $this->hasMany(Option::class)->orderBy('position');
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }
}
