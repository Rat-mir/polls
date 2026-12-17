<?php

namespace App\Services;

use App\Models\PollResponse;
use App\Support\Time;
use Carbon\Carbon;

class ResponseFilter
{
    public function query(int $pollId, array $filters, bool $statistics = false)
    {
        $q = PollResponse::query()->where('responses.poll_id', $pollId);
        if ($statistics) {
            $q->where('responses.excluded', false);
        }
        if (! empty($filters['link_id'])) {
            $q->where('responses.short_link_id', $filters['link_id']);
        }
        if (! empty($filters['suspicious'])) {
            $q->where('responses.suspicious', true);
        }

        return $this->dates($q, $filters, 'responses.created_at');
    }

    public function dates($query, array $filters, string $column)
    {
        if (! empty($filters['from'])) {
            $query->where($column, '>=', Carbon::parse($filters['from'], Time::ZONE)->startOfDay()->utc());
        }
        if (! empty($filters['to'])) {
            $query->where($column, '<', Carbon::parse($filters['to'], Time::ZONE)->addDay()->startOfDay()->utc());
        }

        return $query;
    }
}
