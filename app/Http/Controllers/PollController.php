<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActionRequest;
use App\Http\Requests\AdminRequest;
use App\Http\Requests\FilterRequest;
use App\Http\Requests\PollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PollController extends Controller
{
    public function index(FilterRequest $request)
    {
        return $this->listing($request, false);
    }

    public function deleted(FilterRequest $request)
    {
        return $this->listing($request, true);
    }

    private function listing(FilterRequest $request, bool $deleted)
    {
        $f = $request->validated();
        $query = $deleted ? Poll::onlyTrashed() : Poll::query();
        $query->with('category')->withCount('responses');
        if (! empty($f['category_id'])) {
            $query->where('category_id', $f['category_id']);
        }
        if (! empty($f['status'])) {
            $query->where('status', $f['status']);
        }
        if (! empty($f['search'])) {
            $query->where('title', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['search']).'%');
        }
        match ($f['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at'), 'responses' => $query->orderByDesc('responses_count'),default => $query->orderByDesc('created_at')
        };

        return view('admin.polls', ['polls' => $query->orderByDesc('id')->paginate(10)->withQueryString(), 'categories' => Category::orderBy('title')->get(), 'deleted' => $deleted]);
    }

    public function create()
    {
        Gate::authorize('manage', Poll::class);

        return view('admin.poll-form', ['poll' => new Poll, 'categories' => Category::all()]);
    }

    public function edit(Poll $poll)
    {
        Gate::authorize('manage', Poll::class);

        return view('admin.poll-form', ['poll' => $poll->load('questions.options'), 'categories' => Category::all()]);
    }

    public function store(PollRequest $request, PollService $service)
    {
        $poll = $service->save($request->validated());

        return redirect('/admin/polls/'.$poll->id.'/edit')->with('success', 'Опрос создан');
    }

    public function update(PollRequest $request, Poll $poll, PollService $service)
    {
        $service->save($request->validated(), $poll);

        return back()->with('success', 'Опрос обновлён');
    }

    public function status(ActionRequest $request, Poll $poll, PollService $service)
    {
        $service->transition($poll, $request->validated('status'));

        return back()->with('success', 'Статус изменён');
    }

    public function copy(AdminRequest $request, Poll $poll, PollService $service)
    {
        $copy = $service->copy($poll);

        return redirect('/admin/polls/'.$copy->id.'/edit')->with('success', 'Копия опроса создана');
    }

    public function destroy(AdminRequest $request, Poll $poll)
    {
        DB::transaction(fn () => Poll::lockForUpdate()->findOrFail($poll->id)->delete());

        return redirect('/admin/polls')->with('success','Опрос удалён');
    }
}
