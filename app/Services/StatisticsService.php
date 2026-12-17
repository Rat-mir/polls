<?php

namespace App\Services;

use App\Models\Poll;
use Illuminate\Support\Facades\DB;

class StatisticsService
{
    public function __construct(private ResponseFilter $filter) {}

    public function largestRemainder(array $counts): array
    {
        $total = array_sum($counts);
        if (! $total) {
            return array_fill(0, count($counts), 0);
        }
        $percent = array_map(fn ($n) => intdiv($n * 100, $total), $counts);
        $remainders = array_map(fn ($n) => ($n * 100) % $total, $counts);
        $order = array_keys($counts);
        usort($order, fn ($a, $b) => ($remainders[$b] <=> $remainders[$a]) ?: ($a <=> $b));
        for ($i = 0,$left = 100 - array_sum($percent); $i < $left; $i++) {
            $percent[$order[$i]]++;
        }

        return $percent;
    }

    public function get(Poll $poll, array $filters = []): array
    {
        $poll->load('questions.options');
        $responses = $this->filter->query($poll->id, $filters, true);
        $total = (clone $responses)->count();
        $base = DB::table('answers as a')->joinSub((clone $responses)->select('responses.id'), 'r', fn ($j) => $j->on('r.id', '=', 'a.response_id'))->where('a.answered', true);
        $answered = (clone $base)->selectRaw('a.question_id, COUNT(*) AS n')->groupBy('a.question_id')->pluck('n', 'question_id');
        $choices = (clone $base)->join('answer_choices as c', 'c.answer_id', '=', 'a.id')->selectRaw('c.option_id, COUNT(*) AS n')->groupBy('c.option_id')->pluck('n', 'option_id');
        $scale = (clone $base)->whereNotNull('a.scale_value')->selectRaw('a.question_id, a.scale_value, COUNT(*) AS n')->groupBy('a.question_id', 'a.scale_value')->get()->groupBy('question_id');
        $ranked = (clone $base)->whereNotNull('a.text_value')->selectRaw('a.question_id, a.text_value, ROW_NUMBER() OVER (PARTITION BY a.question_id ORDER BY a.response_id DESC) AS rn');
        $texts = DB::query()->fromSub($ranked, 'recent')->where('rn', '<=', 10)->orderBy('rn')->get()->groupBy('question_id');
        $questions = [];
        foreach ($poll->questions as $q) {
            $n = (int) ($answered[$q->id] ?? 0);
            $item = ['id' => $q->id, 'type' => $q->type, 'text' => $q->text, 'answered' => $n];
            if (! $q->required) {
                $item['skipped'] = $total - $n;
            }
            if (in_array($q->type, ['single', 'multiple'], true)) {
                $counts = $q->options->map(fn ($o) => (int) ($choices[$o->id] ?? 0))->all();
                $percent = $q->type === 'single' ? $this->largestRemainder($counts) : array_map(fn ($c) => $n ? (int) round($c * 100 / $n) : 0, $counts);
                $item['options'] = $q->options->values()->map(fn ($o, $i) => ['id' => $o->id, 'text' => $o->text, 'count' => $counts[$i], 'percent' => $percent[$i]])->all();
            } elseif ($q->type === 'scale') {
                $distribution = array_fill(1, $q->scale_max, 0);
                foreach ($scale[$q->id] ?? [] as $row) {
                    $distribution[$row->scale_value] = (int) $row->n;
                }
                $sum = 0;
                $seen = 0;
                $left = null;
                $right = null;
                $lo = (int) floor(($n + 1) / 2);
                $hi = (int) ceil(($n + 1) / 2);
                foreach ($distribution as $value => $count) {
                    $sum += $value * $count;
                    $seen += $count;
                    if ($n && $seen >= $lo && $left === null) {
                        $left = $value;
                    }
                    if ($n && $seen >= $hi && $right === null) {
                        $right = $value;
                    }
                }
                $item += ['average' => $n ? round($sum / $n, 2) : null, 'median' => $n ? ($left + $right) / 2 : null, 'distribution' => (object) $distribution];
            } else {
                $item['latest'] = collect($texts[$q->id] ?? [])->pluck('text_value')->all();
            }
            $questions[] = $item;
        }

        return ['poll' => ['id' => $poll->id, 'title' => $poll->title, 'status' => $poll->status, 'responses_count' => $total], 'questions' => $questions];
    }

    public static function responsesWord(int $n): string
    {
        if ($n % 100 >= 11 && $n % 100 <= 14) {
            return 'ответов';
        }

        return match ($n % 10) {
            1 => 'ответ',2,3,4 => 'ответа',default => 'ответов'
        };
    }
}
