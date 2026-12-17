<?php

return [
    'required' => 'Поле «:attribute» обязательно.',
    'present' => 'Поле «:attribute» должно присутствовать.',
    'string' => 'Поле «:attribute» должно содержать текст.',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'boolean' => 'Поле «:attribute» должно иметь значение да или нет.',
    'array' => 'Поле «:attribute» должно содержать список.',
    'in' => 'Выбрано недопустимое значение поля «:attribute».',
    'exists' => 'Выбранное значение поля «:attribute» не существует.',
    'unique' => 'Такое значение поля «:attribute» уже существует.',
    'distinct' => 'В поле «:attribute» есть повторяющиеся значения.',
    'date' => 'Поле «:attribute» должно содержать корректную дату.',
    'date_format' => 'Поле «:attribute» должно соответствовать формату :format.',
    'after' => 'Поле «:attribute» должно быть позже :date.',
    'after_or_equal' => 'Поле «:attribute» должно быть не раньше :date.',
    'min' => ['string' => 'Поле «:attribute»: минимум :min символа.', 'numeric' => 'Поле «:attribute»: значение не меньше :min.', 'array' => 'Поле «:attribute»: выберите не меньше :min.'],
    'max' => ['string' => 'Поле «:attribute»: не больше :max символов.', 'numeric' => 'Поле «:attribute»: значение не больше :max.', 'array' => 'Поле «:attribute»: выберите не больше :max.'],
    'size' => ['string' => 'Поле «:attribute» должно содержать :size символа.'],
    'attributes' => [
        'title' => 'Название', 'description' => 'Описание', 'category_id' => 'Категория', 'normalized_title' => 'Название категории',
        'starts_at' => 'Начало', 'ends_at' => 'Окончание', 'expires_at' => 'Срок действия', 'limit' => 'Лимит прохождений',
        'name' => 'Название', 'login' => 'Логин', 'password' => 'Пароль', 'questions' => 'Вопросы', 'answers' => 'Ответы', 'form_token' => 'Идентификатор формы',
        'questions.*.text' => 'Текст вопроса', 'questions.*.options' => 'Варианты ответа', 'questions.*.options.*.text' => 'Текст варианта',
        'questions.*.options.*.quota' => 'Квота', 'questions.*.type' => 'Тип вопроса', 'questions.*.required' => 'Обязательность',
        'questions.*.min_choices' => 'Минимум вариантов', 'questions.*.max_choices' => 'Максимум вариантов', 'questions.*.scale_max' => 'Граница шкалы',
    ],
];
