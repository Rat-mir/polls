<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerRequest;
use App\Services\ParticipationService;
use Illuminate\Http\Request;

class PublicPollController extends Controller
{
    public function show(Request $request, string $code, ParticipationService $service)
    {
        $data = $service->open($code, $request->attributes->get('browser_hash'));
        if ($data['done']) {
            return view('public.message', ['message' => session('thanks') ? 'Спасибо за прохождение опроса' : 'Вы уже прошли этот опрос']);
        }

        return view('public.form', $data);
    }

    public function submit(AnswerRequest $request, string $code, ParticipationService $service)
    {
        $service->submit($request->attributes->get('link'), $request->attributes->get('browser_hash'), $request->validated(), $request->ip(), $request->userAgent() ?? '');

        // A separate success page keeps PRG working even when this was the last allowed response.
        return redirect('/survey/thanks')->with('thanks',true);
    }
}
