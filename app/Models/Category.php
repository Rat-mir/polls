<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['title', 'normalized_title'];

    public function polls()
    {
        return $this->hasMany(Poll::class);
    }
}
