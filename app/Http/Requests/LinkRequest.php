<?php
namespace App\Http\Requests;
class LinkRequest extends AdminRequest {
    public function rules(): array { return ['name'=>'required|string|max:64','limit'=>'nullable|integer|min:1|max:4294967295','expires_at'=>'nullable|date|after:now']; }
}
