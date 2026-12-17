<?php

namespace App\Http\Requests;

class ActionRequest extends AdminRequest
{
    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'poll.status' => ['status' => 'required|in:published,closed'],
            'link.toggle' => ['active' => 'required|boolean'],
            'response.exclude' => ['excluded' => 'required|boolean'],
            'token.create' => ['name' => 'required|string|max:64'],
            default => [],
        };
    }
}
