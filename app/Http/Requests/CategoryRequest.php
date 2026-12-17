<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CategoryRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->title)) {
            $this->merge(['title' => trim($this->title), 'normalized_title' => mb_strtolower(trim($this->title))]);
        }
    }

    public function rules(): array
    {
        return ['title' => 'required|string|min:3|max:255', 'normalized_title' => ['required', 'string', Rule::unique('categories')->ignore($this->route('category')?->id)]];
    }
}
