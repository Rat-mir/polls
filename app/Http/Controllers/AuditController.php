<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\ResponseFilter;

class AuditController extends Controller
{
    public function index(FilterRequest $request, ResponseFilter $filter)
    {
        $f = $request->validated();
        $q = AuditLog::with('user');
        if (! empty($f['user_id'])) {
            $q->where('user_id', $f['user_id']);
        }
        if (! empty($f['entity'])) {
            $q->where('entity', $f['entity']);
        }

        return view('admin.audit', ['logs' => $filter->dates($q, $f, 'created_at')->orderByDesc('id')->paginate(20)->withQueryString(), 'users' => User::all()]);
    }
}
