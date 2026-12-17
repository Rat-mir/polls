<?php

namespace App\Services;

use App\Http\Requests\PollRequest;
use App\Models\Poll;
use App\Models\Question;
use App\Support\Time;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PollService
{
    public function save(array $data, ?Poll $poll = null): Poll
    {
        return DB::transaction(function () use ($data, $poll) {
            $poll = $poll ? Poll::lockForUpdate()->findOrFail($poll->id) : new Poll;
            $exists = $poll->exists;
            $locked = $exists && $poll->status !== 'draft';
            $answered = $exists && $poll->responses()->exists();
            $questions = $poll->exists ? $poll->questions()->with('options')->get() : collect();
            if ($locked) {
                $this->checkEdits($poll, $questions, $data, $answered);
            }
            $poll->fill(collect($data)->only(['title', 'description', 'category_id'])->all());
            $poll->starts_at = Time::utc($data['starts_at'] ?? null);
            $poll->ends_at = Time::utc($data['ends_at'] ?? null);
            if (! $exists) {
                $poll->status = 'draft';
            }
            $poll->save();
            if (! $locked) {
                // Drafts have no responses; model deletes keep the audit trail centralized.
                foreach ($questions as $q) {
                    foreach ($q->options as $o) {
                        $o->delete();
                    } $q->delete();
                }
                foreach (array_values($data['questions']) as $i => $q) {
                    $this->createQuestion($poll, $q, $i + 1);
                }
            } else {
                // Move into a temporary range before changing unique (poll_id, position).
                foreach ($questions as $i => $q) {
                    DB::table('questions')->where('id', $q->id)->update(['position' => 1000000 + $i]);
                }
                foreach (array_values($data['questions']) as $i => $item) {
                    $q = $questions->firstWhere('id', (int) $item['id']);
                    $q->fill(['text' => $item['text'], 'position' => $i + 1]);
                    DB::table('questions')->where('id', $q->id)->update(['position' => $i + 1]);
                    $q->save();
                    // Texts may be exchanged between options; free normalized keys first.
                    foreach ($q->options as $option) {
                        $option->normalized_text = '~'.bin2hex(random_bytes(16));
                        $option->saveQuietly();
                    }
                    foreach ($item['options'] ?? [] as $o) {
                        $option = $q->options->firstWhere('id', (int) $o['id']);
                        $option->update(['text' => $o['text'], 'normalized_text' => mb_strtolower(trim($o['text']))]);
                    }
                }
            }

            return $poll->fresh(['questions.options']);
        }, 5);
    }

    public function createQuestion(Poll $poll, array $q, int $position): Question
    {
        $question = $poll->questions()->create(collect($q)->only(['type', 'text', 'required', 'min_choices', 'max_choices', 'scale_max'])->all() + ['position' => $position]);
        foreach (array_values($q['options'] ?? []) as $i => $o) {
            $question->options()->create(['text' => $o['text'], 'normalized_text' => mb_strtolower(trim($o['text'])), 'position' => $i + 1, 'quota' => $o['quota'] ?? null]);
        }

        return $question;
    }

    private function checkEdits(Poll $poll, $questions, array $data, bool $answered): void
    {
        $fail = fn ($key, $text) => throw ValidationException::withMessages([$key => $text]);
        if ($answered && (int) $data['category_id'] !== $poll->category_id) {
            $fail('category_id', 'После получения ответов категория не меняется.');
        }
        $ids = array_map(fn ($q) => (int) ($q['id'] ?? 0), array_values($data['questions']));
        if (count($ids) !== $questions->count() || count(array_unique($ids)) !== count($ids) || array_diff($ids, $questions->pluck('id')->all())) {
            $fail('questions', 'Нельзя добавлять или удалять вопросы.');
        }
        foreach (array_values($data['questions']) as $i => $item) {
            $q = $questions->firstWhere('id', (int) $item['id']);
            foreach (['type', 'required', 'min_choices', 'max_choices', 'scale_max'] as $field) {
                $changed = $field === 'required'
                    ? (bool) ($item[$field] ?? false) !== $q->required
                    : (string) ($item[$field] ?? null) !== (string) $q->$field;
                if ($changed) {
                    $fail("questions.$i.$field", 'Структура опубликованного опроса защищена.');
                }
            }
            if ($answered && $q->position !== $i + 1) {
                $fail("questions.$i.text", 'После получения ответов порядок защищён.');
            }
            $options = $item['options'] ?? [];
            $optionIds = array_map(fn ($o) => (int) ($o['id'] ?? 0), $options);
            if (count($optionIds) !== $q->options->count() || count(array_unique($optionIds)) !== count($optionIds) || array_diff($optionIds, $q->options->pluck('id')->all())) {
                $fail("questions.$i.options", 'Нельзя добавлять или удалять варианты.');
            }
            foreach ($options as $j => $o) {
                $original = $q->options->firstWhere('id', (int) $o['id']);
                if ((string) ($o['quota'] ?? null) !== (string) $original->quota) {
                    $fail("questions.$i.options.$j.quota", 'Квоту можно менять только в черновике.');
                }
            }
        }
    }

    public function transition(Poll $poll, string $status): void
    {
        DB::transaction(function () use ($poll, $status) {
            $poll = Poll::lockForUpdate()->findOrFail($poll->id);
            $valid = ($poll->status === 'draft' && $status === 'published') || ($poll->status === 'published' && $status === 'closed') || ($poll->status === 'closed' && $status === 'published' && (! $poll->ends_at || $poll->ends_at->isFuture()));
            if (! $valid) {
                throw ValidationException::withMessages(['status' => 'Недопустимый переход статуса.']);
            }
            if ($status === 'published') {
                $data = $poll->load('questions.options')->toArray();
                $v = Validator::make($data, PollRequest::definitionRules());
                $v->after(fn ($v) => PollRequest::validateTypes($v, $data['questions']));
                $v->validate();
            }
            $poll->update(['status' => $status]);
        }, 5);
    }

    public function copy(Poll $poll): Poll
    {
        return DB::transaction(function () use ($poll) {
            $poll = Poll::lockForUpdate()->findOrFail($poll->id)->load('questions.options');
            $n = 1;
            do {
                $suffix = $n === 1 ? ' (копия)' : ' (копия '.$n.')';
                $title = mb_substr($poll->title, 0, 255 - mb_strlen($suffix)).$suffix;
                $n++;
            } while (Poll::withTrashed()->where('title', $title)->exists());
            $copy = Poll::create(['title' => $title, 'description' => $poll->description, 'category_id' => $poll->category_id, 'starts_at' => $poll->starts_at, 'ends_at' => $poll->ends_at, 'status' => 'draft']);
            foreach ($poll->questions as $q) {
                $this->createQuestion($copy, $q->toArray(), $q->position);
            }

            return $copy;
        }, 5);
    }
}
