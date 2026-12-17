<?php

namespace App\Services;

use App\Models\Poll;

class PollSnapshot
{
    public static function capture(Poll $poll): array
    {
        return $poll->questions->mapWithKeys(fn ($q) => [$q->id => [
            'text' => $q->text,
            'position' => $q->position,
            'options' => $q->options->pluck('text', 'id')->all(),
        ]])->all();
    }
}
