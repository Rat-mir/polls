<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActionRequest;
use App\Http\Requests\AdminRequest;
use App\Http\Requests\LinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\LinkService;
use Illuminate\Support\Facades\DB;

class LinkController extends Controller
{
    public function index(Poll $poll)
    {
        return view('admin.links', ['poll' => $poll, 'links' => $poll->links()->orderByDesc('id')->get()]);
    }

    public function store(LinkRequest $request, Poll $poll, LinkService $service)
    {
        $link = $service->create($poll, $request->validated());

        return back()->with('success', 'Ссылка создана: '.url('/'.$link->code));
    }

    public function toggle(ActionRequest $request, Poll $poll, ShortLink $link)
    {
        abort_unless($link->poll_id === $poll->id, 404);
        DB::transaction(function () use ($poll, $link, $request) {
            Poll::lockForUpdate()->findOrFail($poll->id);
            ShortLink::lockForUpdate()->findOrFail($link->id)->update(['active' => $request->boolean('active')]);
        }, 5);

        return back()->with('success', 'Ссылка обновлена');
    }

    public function destroy(AdminRequest $request, Poll $poll, ShortLink $link)
    {
        abort_unless($link->poll_id === $poll->id, 404);
        DB::transaction(function () use ($poll, $link) {
            Poll::lockForUpdate()->findOrFail($poll->id);
            ShortLink::lockForUpdate()->findOrFail($link->id)->delete();
        }, 5);

        return back()->with('success','Ссылка удалена');
    }
}
