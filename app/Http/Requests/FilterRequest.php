<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['link_id' => 'nullable|integer', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($this->filled('from') ? '|after_or_equal:from' : ''), 'suspicious' => 'nullable|boolean', 'category_id' => 'nullable|integer', 'status' => 'nullable|in:draft,published,closed', 'search' => 'nullable|string|max:255', 'sort' => 'nullable|in:newest,oldest,responses', 'user_id' => 'nullable|integer', 'entity' => 'nullable|string|max:64'];
    }
}
