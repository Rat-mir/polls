<?php
namespace App\Http\Controllers;
use App\Models\{ApiToken,Poll};
use App\Http\Requests\{ActionRequest,AdminRequest};
use Illuminate\Support\Facades\Gate;
class TokenController extends Controller {
    public function index() { Gate::authorize('manage',Poll::class); return view('admin.tokens',['tokens'=>ApiToken::orderByDesc('id')->get()]); }
    public function store(ActionRequest $request) {
        $plain=bin2hex(random_bytes(32));
        ApiToken::create(['user_id'=>$request->user()->id,'name'=>$request->validated('name'),'token_hash'=>hash('sha256',$plain)]);
        return back()->with('token',$plain)->with('success','Токен создан. Скопируйте его сейчас: он показывается один раз.');
    }
    public function revoke(AdminRequest $request,ApiToken $token) { $token->update(['revoked_at'=>now()]); return back()->with('success','Токен отозван'); }
}
