<?php

namespace App\Services;

use App\Models\Poll;
use App\Support\Time;

class CsvService
{
    public function __construct(private ResponseFilter $filter) {}

    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value;
    }

    public function stream(Poll $poll, array $filters)
    {
        $questions = $poll->questions()->pluck('id')->all();

        return response()->streamDownload(function () use ($poll, $filters, $questions) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['ID', 'Ссылка', 'IP', 'User-Agent', 'Дата (Asia/Yekaterinburg)', 'Длительность', 'Подозрительное', 'Исключено'], array_map(fn ($id) => 'Вопрос #'.$id.' (текст на момент ответа)', $questions)), ';', '"', '');
            $this->filter->query($poll->id, $filters)->with(['link', 'answers'])->chunkById(200, function ($rows) use ($out, $questions) {
                foreach ($rows as $r) {
                    $line = [$r->id, $r->link->name.' / '.$r->link->code.($r->link->trashed() ? ' (удалена)' : ''), $r->ip, $r->user_agent, Time::display($r->created_at), sprintf('%02d:%02d', intdiv($r->duration, 60), $r->duration % 60), $r->suspicious ? 'да' : 'нет', $r->excluded ? 'да' : 'нет'];
                    $answers = $r->answers->keyBy('question_id');
                    foreach ($questions as $id) {
                        $a = $answers[$id] ?? null;
                        $value = $a ? ($a->scale_value ?? $a->text_value ?? collect($a->snapshot['options'])->pluck('text')->implode(' | ')) : '';
                        $line[] = $a ? $a->question_text.': '.($a->answered ? $value : '[пропуск]') : '';
                    }
                    fputcsv($out, array_map(fn ($v) => $this->safe($v), $line), ';', '"', '');
                }
            }, 'responses.id', 'id');
            fclose($out);
        }, 'poll-'.$poll->id.'-responses.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
