<?php

namespace App\Http\Requests;

use App\Support\Time;

class LinkRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:64', 'limit' => 'nullable|integer|min:1|max:4294967295', 'expires_at' => 'nullable|date'];
    }

    public function withValidator($v): void
    {
        $v->after(function ($v) {
            if (! $v->errors()->has('expires_at') && $this->filled('expires_at') && Time::utc($this->input('expires_at'))->lte(now())) {
                $v->errors()->add('expires_at', 'Срок действия должен быть в будущем (Екатеринбург).');
            }
        });
    }
}
