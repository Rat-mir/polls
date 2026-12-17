<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Support\Facades\DB;

class FakeResponseService
{
    /** Bounded batches avoid retaining 50,000 response graphs in memory. */
    public function generate(Poll $poll, int $count, ?callable $progress = null): void
    {
        $link = ShortLink::firstOrCreate(['poll_id' => $poll->id, 'name' => 'Нагрузочная проверка'], ['code' => app(LinkService::class)->generateCode()]);
        $size = max(1, min(100, intdiv(1000, max(1, $poll->questions()->count()))));
        for ($offset = 0; $offset < $count; $offset += $size) {
            $n = min($size, $count - $offset);
            DB::transaction(function () use ($poll, $link, $n) {
                $poll = Poll::lockForUpdate()->findOrFail($poll->id)->load('questions.options');
                ShortLink::lockForUpdate()->findOrFail($link->id);
                if ($poll->questions->isEmpty()) {
                    throw new \RuntimeException('У опроса нет вопросов');
                }
                $forms = [];
                $responses = [];
                $definitions = [];
                $now = now();
                for ($i = 0; $i < $n; $i++) {
                    $token = bin2hex(random_bytes(32));
                    $browser = hash('sha256', $token);
                    $duration = random_int(3, 15) * $poll->questions->count();
                    $forms[] = ['token' => $token, 'short_link_id' => $link->id, 'browser_hash' => $browser, 'issued_at' => $now->copy()->subSeconds($duration), 'consumed_at' => $now, 'definition' => json_encode(PollSnapshot::capture($poll), JSON_UNESCAPED_UNICODE)];
                    $responses[] = ['poll_id' => $poll->id, 'short_link_id' => $link->id, 'form_token' => $token, 'browser_hash' => $browser, 'ip' => '127.0.0.1', 'user_agent' => 'Pollspace load generator', 'duration' => $duration, 'suspicious' => false, 'excluded' => false, 'created_at' => $now, 'updated_at' => $now];
                    foreach ($poll->questions as $q) {
                        $selected = [];
                        $value = null;
                        if (in_array($q->type, ['single', 'multiple'], true)) {
                            $available = $q->options->filter(fn ($o) => $o->quota === null || $o->used < $o->quota);
                            if ($available->isEmpty() && $q->required) {
                                throw new \RuntimeException('Все квоты обязательного вопроса исчерпаны');
                            }
                            $choose = $available->isNotEmpty() ? ($q->type === 'single' ? 1 : random_int($q->min_choices, $q->max_choices)) : 0;
                            $selected = $available->shuffle()->take($choose);
                            if ($q->type === 'single') {
                                foreach ($selected as $o) {
                                    $o->used++;
                                }
                            }
                        } elseif ($q->type === 'scale') {
                            $value = random_int(1, $q->scale_max);
                        } else {
                            $value = 'Учебный ответ '.random_int(1, 1000);
                        }
                        $selected = collect($selected);
                        $definitions[] = ['token' => $token, 'question_id' => $q->id, 'question_text' => $q->text, 'answered' => $value !== null || $selected->isNotEmpty(),
                            'snapshot' => json_encode(['type' => $q->type, 'required' => $q->required, 'position' => $q->position, 'options' => $selected->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->values()->all()], JSON_UNESCAPED_UNICODE),
                            'text_value' => $q->type === 'text' ? $value : null, 'scale_value' => $q->type === 'scale' ? $value : null, 'choices' => $selected->pluck('id')->all()];
                    }
                }
                DB::table('poll_forms')->insert($forms);
                DB::table('responses')->insert($responses);
                $ids = DB::table('responses')->whereIn('form_token', array_column($forms, 'token'))->pluck('id', 'form_token');
                $answers = [];
                foreach ($definitions as $d) {
                    $d['response_id'] = $ids[$d['token']];
                    unset($d['token'],$d['choices']);
                    $answers[] = $d;
                }
                foreach (array_chunk($answers, 500) as $chunk) {
                    DB::table('answers')->insert($chunk);
                }
                $answerIds = DB::table('answers')->whereIn('response_id', $ids->values())->get(['id', 'response_id', 'question_id'])->keyBy(fn ($a) => $a->response_id.':'.$a->question_id);
                $choices = [];
                foreach ($definitions as $d) {
                    foreach ($d['choices'] as $optionId) {
                        $choices[] = ['answer_id' => $answerIds[$ids[$d['token']].':'.$d['question_id']]->id, 'option_id' => $optionId];
                    }
                }
                foreach (array_chunk($choices, 1000) as $chunk) {
                    DB::table('answer_choices')->insert($chunk);
                }
                foreach ($poll->questions as $q) {
                    if ($q->type === 'single') {
                        foreach ($q->options as $o) {
                            DB::table('options')->where('id', $o->id)->update(['used' => $o->used]);
                        }
                    }
                }
                DB::table('short_links')->where('id', $link->id)->incrementEach(['completed' => $n, 'visits' => $n]);
            }, 5);
            if ($progress) {
                $progress($n);
            }
        }
    }
}
