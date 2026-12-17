<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    protected $fillable = ['poll_id', 'code', 'name', 'active', 'limit', 'expires_at', 'visits', 'completed'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'expires_at' => 'datetime'];
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function getStateAttribute(): string
    {
        if (! $this->active) {
            return 'неактивна';
        }
        if ($this->expires_at?->isPast()) {
            return 'истёк срок';
        }
        if ($this->limit !== null && $this->completed >= $this->limit) {
            return 'лимит исчерпан';
        }

        return 'активна';
    }
}
