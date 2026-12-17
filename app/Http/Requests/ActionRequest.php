<?php
namespace App\Http\Requests;
class ActionRequest extends AdminRequest {
    public function rules(): array { return ['status'=>'sometimes|required|in:published,closed','active'=>'sometimes|required|boolean','excluded'=>'sometimes|required|boolean','name'=>'sometimes|required|string|max:64']; }
}
