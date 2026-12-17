<?php

namespace App\Http\Requests;

use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage', Poll::class);
    }

    public function rules(): array
    {
        return [];
    }
}
