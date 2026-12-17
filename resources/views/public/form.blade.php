@extends('layout')
@section('title', 'Опрос')
@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow" style="margin:0">{{ $poll->category->title }}</span>
            <h1 style="margin-top:10px">{{ $poll->title }}</h1>
            <p style="white-space:pre-wrap;margin-top:14px">{{ $poll->description }}</p>
        </div>
    </div>
    <p class="hint">Вопросы со звёздочкой * обязательны.</p>
    <form method="post" action="/{{ $link->code }}" id="participation">
        @csrf
        <input type="hidden" name="form_token" value="{{ $token }}">
        <input type="hidden" name="answers_placeholder" value="1">
        @foreach($poll->questions as $i=>$q)
            <section
                class="panel public-question"
                data-type="{{ $q->type }}"
                data-required="{{ $q->required?1:0 }}"
                data-min="{{ $q->min_choices??0 }}"
                data-max="{{ $q->max_choices??0 }}"
            >
                <h2>
                    {{ $i+1 }}. {{ $q->text }}
                    @if($q->required)
                        <span class="required">*</span>
                    @endif
                </h2>
                @if(in_array($q->type,['single','multiple']))
                    @if($q->type==='multiple')
                        <p class="hint">Выберите от {{ $q->min_choices }} до {{ $q->max_choices }} вариантов.</p>
                    @endif
                    @foreach($q->options as $o)
                        @php($exhausted=$q->type==='single' && $o->quota!==null && $o->used >= $o->quota)
                        <label class="answer-choice {{ $exhausted?'disabled':'' }}">
                            <input
                                type="{{ $q->type==='single'?'radio':'checkbox' }}"
                                name="answers[{{ $q->id }}]{{ $q->type==='multiple'?'[]':'' }}"
                                value="{{ $o->id }}"
                                @disabled($exhausted)
                                @checked($q->type==='single'?old('answers.'.$q->id)==$o->id:in_array($o->id,(array)old('answers.'.$q->id,[])))
                            >
                            {{ $o->text }}
                            @if($exhausted)
                                <span class="badge">Квота исчерпана</span>
                            @endif
                        </label>
                    @endforeach
                @elseif($q->type==='scale')
                    <label>
                        Оценка от 1 до {{ $q->scale_max }}
                        <select name="answers[{{ $q->id }}]">
                            <option value="">Выберите оценку</option>
                            @for($v=1;$v<=$q->scale_max;$v++)
                                <option value="{{ $v }}" @selected(old('answers.'.$q->id)==$v)>{{ $v }}</option>
                            @endfor
                        </select>
                    </label>
                @else
                    <label>
                        Ваш ответ
                        <textarea name="answers[{{ $q->id }}]" maxlength="500" placeholder="Напишите здесь…">{{ is_string(old('answers.'.$q->id))?old('answers.'.$q->id):'' }}</textarea>
                    </label>
                @endif
                @foreach($errors->get('answers.'.$q->id) as $error)
                    <p class="field-error">{{ $error }}</p>
                @endforeach
                @foreach($errors->get('answers.'.$q->id.'.*') as $messages)
                    @foreach((array)$messages as $error)
                        <p class="field-error">{{ $error }}</p>
                    @endforeach
                @endforeach
            </section>
        @endforeach
        <button id="finish">Завершить опрос →</button>
        <p class="hint" style="margin-top:14px" id="completion-hint">Проверьте обязательные вопросы перед отправкой.</p>
    </form>
@endsection
@push('scripts')
    <script src="/participation.js" defer></script>
@endpush
