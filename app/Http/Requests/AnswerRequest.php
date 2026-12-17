<?php

namespace App\Http\Requests;

use App\Models\ShortLink;
use App\Services\ParticipationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AnswerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('answers')) {
            $this->merge(['answers' => []]);
        }
        $answers = $this->input('answers');
        if (is_array($answers)) {
            foreach ($answers as &$value) {
                if (is_string($value)) {
                    $value = trim($value);
                } if ($value === []) {
                    $value = null;
                }
            }
            $this->merge(['answers' => $answers]);
        }
    }

    public function authorize(): bool
    {
        $link = ShortLink::withTrashed()->with('poll')->where('code', $this->route('code'))->first();
        $state = app(ParticipationService::class)->check($link, $this->attributes->get('browser_hash'));
        if ($state === 'done') {
            throw new HttpResponseException(response()->view('public.message', ['message' => 'Вы уже прошли этот опрос']));
        }
        $this->attributes->set('link', $link);

        return true;
    }

    public function rules(): array
    {
        return self::rulesFor($this->attributes->get('link')->poll->load('questions.options'));
    }

    public static function rulesFor($poll): array
    {
        $rules = ['form_token' => 'required|string|size:64', 'answers' => 'present|array'];
        foreach ($poll->questions as $q) {
            $key = 'answers.'.$q->id;
            $required = $q->required ? 'required' : 'nullable';
            $rules[$key] = match ($q->type) {
                'single' => [$required, 'integer', Rule::in($q->options->pluck('id')->all())],
                'multiple' => [$required, 'array', 'min:'.$q->min_choices, 'max:'.$q->max_choices],
                'scale' => [$required, 'integer', 'min:1', 'max:'.$q->scale_max],
                'text' => [$required, 'string', 'max:500'],
            };
            if ($q->type === 'multiple') {
                $rules[$key.'.*'] = ['required', 'integer', 'distinct', Rule::in($q->options->pluck('id')->all())];
            }
        }

        return $rules;
    }

    public function withValidator($v): void
    {
        $v->after(fn ($v) => self::unknownQuestions($v, $this->all(), $this->attributes->get('link')->poll));
    }

    public static function unknownQuestions($v, array $data, $poll): void
    {
        if (! is_array($data['answers'] ?? null)) {
            return;
        }
        foreach (array_keys($data['answers']) as $id) {
            if (! $poll->questions->contains('id', (string) $id)) {
                $v->errors()->add('answers.'.$id, 'Неизвестный вопрос.');
            }
        }
    }

    public static function validateAnswers(array $data, $poll): array
    {
        $data['answers'] ??= [];
        $v = Validator::make($data, self::rulesFor($poll));
        $v->after(fn ($v) => self::unknownQuestions($v, $data, $poll));

        return $v->validate() + ['answers' => []];
    }
}
