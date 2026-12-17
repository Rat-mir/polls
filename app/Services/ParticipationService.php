<?php

namespace App\Services;

use App\Http\Requests\AnswerRequest;
use App\Models\Answer;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Support\Time;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipationService
{
    /** Order is part of the public HTTP contract, including POST requests. */
    public function check(?ShortLink $link, string $browser): string
    {
        abort_if(! $link || $link->poll->status === 'draft', 404);
        abort_if($link->trashed() || $link->poll->trashed(), 410, 'Опрос больше не доступен');
        abort_if(! $link->active || $link->expires_at?->lte(now()), 403, 'Ссылка недействительна');
        $poll = $link->poll;
        $message = 'Опрос не проводится';
        if ($poll->starts_at?->isFuture()) {
            $message .= '. Начало: '.Time::display($poll->starts_at);
        }
        abort_if($poll->status === 'closed' || $poll->starts_at?->isFuture() || $poll->ends_at?->lte(now()), 403, $message);
        abort_if($link->limit !== null && $link->completed >= $link->limit, 403, 'Лимит прохождений исчерпан');

        return PollResponse::where('short_link_id', $link->id)->where('browser_hash', $browser)->exists() ? 'done' : 'form';
    }

    public function open(string $code, string $browser): array
    {
        $found = ShortLink::withTrashed()->where('code', $code)->first();
        abort_unless($found, 404);

        return DB::transaction(function () use ($found, $browser) {
            $poll = Poll::withTrashed()->lockForUpdate()->findOrFail($found->poll_id);
            $link = ShortLink::withTrashed()->lockForUpdate()->findOrFail($found->id);
            $link->setRelation('poll', $poll);
            if ($this->check($link, $browser) === 'done') {
                return ['done' => true];
            }
            $visit = DB::table('link_visits')->where('short_link_id', $link->id)->where('browser_hash', $browser)->first();
            if (! $visit || Carbon::parse($visit->last_counted_at)->lte(now()->subMinutes(30))) {
                DB::table('link_visits')->updateOrInsert(['short_link_id' => $link->id, 'browser_hash' => $browser], ['last_counted_at' => now()]);
                $link->increment('visits');
            }
            $token = bin2hex(random_bytes(32));
            $poll->load('category', 'questions.options');
            DB::table('poll_forms')->insert(['token' => $token, 'short_link_id' => $link->id, 'browser_hash' => $browser, 'issued_at' => now(), 'definition' => json_encode(PollSnapshot::capture($poll), JSON_UNESCAPED_UNICODE)]);

            return ['done' => false, 'poll' => $poll, 'link' => $link, 'token' => $token];
        }, 5);
    }

    public function submit(ShortLink $found, string $browser, array $data, string $ip, string $agent): PollResponse
    {
        return DB::transaction(function () use ($found, $browser, $data, $ip, $agent) {
            // A poll lock coordinates quotas across different links and concurrent admin edits.
            $poll = Poll::withTrashed()->lockForUpdate()->findOrFail($found->poll_id);
            $link = ShortLink::withTrashed()->lockForUpdate()->findOrFail($found->id);
            $link->setRelation('poll', $poll);
            if ($this->check($link, $browser) === 'done') {
                throw ValidationException::withMessages(['answers' => 'Вы уже прошли этот опрос']);
            }
            $poll->load('questions.options');
            $data = AnswerRequest::validateAnswers($data, $poll);
            $form = DB::table('poll_forms')->where('token', $data['form_token'])->lockForUpdate()->first();
            if (! $form || $form->short_link_id !== $link->id || ! hash_equals($form->browser_hash, $browser) || $form->consumed_at) {
                throw ValidationException::withMessages(['form_token' => 'Форма недействительна. Откройте ссылку заново.']);
            }
            $duration = max(0, now()->timestamp - Carbon::parse($form->issued_at)->timestamp);
            $definition = json_decode($form->definition, true, 512, JSON_THROW_ON_ERROR);
            $response = PollResponse::create(['poll_id' => $poll->id, 'short_link_id' => $link->id, 'form_token' => $form->token,
                'browser_hash' => $browser, 'ip' => $ip, 'user_agent' => $agent, 'duration' => $duration, 'suspicious' => $duration < 3 * $poll->questions->count()]);
            foreach ($poll->questions as $q) {
                $value = $data['answers'][$q->id] ?? null;
                if (is_string($value)) {
                    $value = trim($value);
                }
                $answered = $value !== null && $value !== '' && $value !== [];
                $selected = in_array($q->type, ['single', 'multiple'], true) && $answered ? array_map('intval', (array) $value) : [];
                $options = $q->options->whereIn('id', $selected);
                if ($q->type === 'single' && $answered) {
                    $option = $options->first();
                    // Conditional write adds a second guard even though the poll row is locked.
                    $affected = DB::table('options')->where('id', $option->id)->where(fn ($b) => $b->whereNull('quota')->orWhereColumn('used', '<', 'quota'))->increment('used');
                    if (! $affected) {
                        throw ValidationException::withMessages(['answers.'.$q->id => 'Квота выбранного варианта исчерпана. Выберите другой.']);
                    }
                }
                $seen = $definition[$q->id];
                $snapshot = ['type' => $q->type, 'required' => $q->required, 'position' => $seen['position'], 'options' => $options->map(fn ($o) => ['id' => $o->id, 'text' => $seen['options'][$o->id]])->values()->all()];
                $answer = Answer::create(['response_id' => $response->id, 'question_id' => $q->id, 'question_text' => $seen['text'], 'snapshot' => $snapshot, 'answered' => $answered,
                    'scale_value' => $q->type === 'scale' && $answered ? (int) $value : null, 'text_value' => $q->type === 'text' ? $value : null]);
                foreach ($selected as $id) {
                    DB::table('answer_choices')->insert(['answer_id' => $answer->id, 'option_id' => $id]);
                }
            }
            $link->increment('completed');
            DB::table('poll_forms')->where('token', $form->token)->update(['consumed_at' => now()]);

            return $response;
        }, 5);
    }
}
