<?php

namespace App\Http\Requests;

use App\Support\Time;
use Illuminate\Validation\Validator;

class PollRequest extends AdminRequest
{
    public function rules(): array
    {
        return self::definitionRules();
    }

    public static function definitionRules(): array
    {
        return [
            'title' => 'required|string|min:3|max:255', 'description' => 'required|string|max:2000',
            'category_id' => 'required|integer|exists:categories,id', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date',
            'questions' => 'required|array|min:1', 'questions.*' => 'required|array',
            'questions.*.id' => 'nullable|integer', 'questions.*.type' => 'required|in:single,multiple,scale,text',
            'questions.*.text' => 'required|string|min:3|max:255', 'questions.*.required' => 'required|boolean',
            'questions.*.scale_max' => 'nullable|integer|in:5,10', 'questions.*.min_choices' => 'nullable|integer|min:1|max:6',
            'questions.*.max_choices' => 'nullable|integer|min:1|max:6', 'questions.*.options' => 'sometimes|array|max:6',
            'questions.*.options.*' => 'required|array', 'questions.*.options.*.id' => 'nullable|integer',
            'questions.*.options.*.text' => 'required|string|max:128',
            'questions.*.options.*.quota' => 'nullable|integer|min:1|max:4294967295',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            self::validateTypes($v, $this->input('questions', []));
            if (! $v->errors()->has('starts_at') && ! $v->errors()->has('ends_at') && $this->filled('starts_at') && $this->filled('ends_at') && Time::utc($this->input('ends_at'))->lte(Time::utc($this->input('starts_at')))) {
                $v->errors()->add('ends_at', 'Окончание должно быть позже начала.');
            }
        });
    }

    public static function validateTypes(Validator $v, mixed $questions): void
    {
        if (! is_array($questions)) {
            return;
        }
        foreach ($questions as $i => $q) {
            if (! is_array($q)) {
                continue;
            }
            $type = $q['type'] ?? '';
            $options = $q['options'] ?? [];
            if (! is_array($options)) {
                continue;
            }
            if (in_array($type, ['single', 'multiple'], true)) {
                if (count($options) < 2 || count($options) > 6) {
                    $v->errors()->add("questions.$i.options", 'Нужно от 2 до 6 вариантов.');
                }
                $seen = [];
                foreach ($options as $j => $o) {
                    if (! is_array($o) || ! is_string($o['text'] ?? null)) {
                        continue;
                    }
                    $normal = mb_strtolower(trim($o['text']));
                    if ($normal === '' || in_array($normal, $seen, true)) {
                        $v->errors()->add("questions.$i.options.$j.text", 'Вариант пустой или повторяется.');
                    }
                    $seen[] = $normal;
                    if ($type !== 'single' && isset($o['quota'])) {
                        $v->errors()->add("questions.$i.options.$j.quota", 'Квоты доступны только для single.');
                    }
                }
            } elseif (count($options)) {
                $v->errors()->add("questions.$i.options", 'У этого типа нет вариантов.');
            }
            if ($type === 'multiple' && (! isset($q['min_choices'],$q['max_choices']) || $q['min_choices'] < 1 || $q['max_choices'] < $q['min_choices'] || $q['max_choices'] > count($options))) {
                $v->errors()->add("questions.$i.max_choices", 'Нужно 1 ≤ min ≤ max ≤ число вариантов.');
            }
            if ($type === 'scale' && ! in_array((string) ($q['scale_max'] ?? ''), ['5', '10'], true)) {
                $v->errors()->add("questions.$i.scale_max", 'Шкала должна быть 5 или 10.');
            }
            foreach (['min_choices', 'max_choices', 'scale_max'] as $field) {
                if (isset($q[$field]) && (($field === 'scale_max' && $type !== 'scale') || ($field !== 'scale_max' && $type !== 'multiple'))) {
                    $v->errors()->add("questions.$i.$field", 'Параметр не относится к этому типу.');
                }
            }
        }
    }

    protected function prepareForValidation(): void
    {
        $questions = $this->input('questions');
        if (is_array($questions)) {
            foreach ($questions as &$q) {
                if (is_array($q)) {
                    $q['required'] = $q['required'] ?? true;
                }
            }
            $this->merge(['questions' => $questions]);
        }
    }
}
