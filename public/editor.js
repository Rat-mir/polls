(() => {
    "use strict";
    const data = window.pollEditorData,
        root = document.querySelector("#questions");
    let questions = Array.from(data.questions);
    const defaults = () => ({
        type: "single",
        text: "",
        required: true,
        options: [
            { text: "", quota: null },
            { text: "", quota: null },
        ],
    });
    if (!questions.length) questions.push(defaults());
    function el(tag, cls, text) {
        const e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }
    function error(parent, path) {
        for (const msg of data.errors[path] || [])
            parent.append(el("div", "field-error", msg));
    }
    function field(parent, title, name, value, change, opts = {}) {
        const label = el("label", "", title),
            input = el("input");
        input.name = name;
        input.value = value ?? "";
        input.type = opts.type || "text";
        if (opts.readonly) input.readOnly = true;
        if (opts.max) input.maxLength = opts.max;
        input.addEventListener("input", () => change(input.value));
        label.append(input);
        parent.append(label);
        error(label, name.replace(/\[/g, ".").replace(/\]/g, ""));
        return input;
    }
    function hidden(parent, name, value) {
        const input = el("input");
        input.type = "hidden";
        input.name = name;
        input.value = value ?? "";
        parent.append(input);
    }
    function button(parent, text, callback) {
        const b = el("button", "secondary small", text);
        b.type = "button";
        b.onclick = callback;
        parent.append(b);
        return b;
    }
    function draw() {
        root.replaceChildren();
        error(root, "questions");
        questions.forEach((q, i) => {
            const box = el("section", "panel question"),
                head = el("div", "question-head"),
                actions = el("div", "row"),
                prefix = `questions[${i}]`;
            head.append(
                el(
                    "span",
                    "question-number",
                    `Вопрос ${String(i + 1).padStart(2, "0")}`,
                ),
                actions,
            );
            box.append(head);
            if (!data.answered) {
                button(actions, "↑", () => {
                    if (i) {
                        [questions[i - 1], questions[i]] = [
                            questions[i],
                            questions[i - 1],
                        ];
                        draw();
                    }
                });
                button(actions, "↓", () => {
                    if (i < questions.length - 1) {
                        [questions[i + 1], questions[i]] = [
                            questions[i],
                            questions[i + 1],
                        ];
                        draw();
                    }
                });
            }
            if (!data.locked)
                button(actions, "Удалить", () => {
                    questions.splice(i, 1);
                    draw();
                });
            if (q.id) hidden(box, prefix + "[id]", q.id);
            const grid = el("div", "grid");
            field(
                grid,
                "Текст вопроса",
                prefix + "[text]",
                q.text,
                (v) => (q.text = v),
                { max: 255 },
            );
            const typeLabel = el("label", "", "Тип вопроса"),
                select = el("select");
            select.name = prefix + "[type]";
            for (const [code, name] of Object.entries({
                single: "Один вариант",
                multiple: "Несколько вариантов",
                scale: "Шкала",
                text: "Свободный ответ",
            })) {
                const o = el("option", "", name);
                o.value = code;
                o.selected = q.type === code;
                select.append(o);
            }
            select.disabled = data.locked;
            if (data.locked) hidden(typeLabel, prefix + "[type]", q.type);
            select.onchange = () => {
                q.type = select.value;
                q.min_choices = null;
                q.max_choices = null;
                q.scale_max = null;
                q.options = [];
                if (["single", "multiple"].includes(q.type))
                    q.options = [{ text: "" }, { text: "" }];
                if (q.type === "multiple") {
                    q.min_choices = 1;
                    q.max_choices = 2;
                }
                if (q.type === "scale") q.scale_max = 5;
                draw();
            };
            typeLabel.append(select);
            grid.append(typeLabel);
            box.append(grid);
            error(typeLabel, `questions.${i}.type`);
            const req = el("label", "check"),
                check = el("input");
            check.type = "checkbox";
            check.checked = !!Number(q.required);
            check.disabled = data.locked;
            check.onchange = () => {
                q.required = check.checked;
                draw();
            };
            hidden(box, prefix + "[required]", check.checked ? 1 : 0);
            req.append(check, document.createTextNode("Обязательный вопрос"));
            box.append(req);
            error(box, `questions.${i}.required`);
            if (q.type === "multiple") {
                const settings = el("div", "grid");
                field(
                    settings,
                    "Минимум вариантов",
                    prefix + "[min_choices]",
                    q.min_choices,
                    (v) => (q.min_choices = v),
                    { type: "number", readonly: data.locked },
                );
                field(
                    settings,
                    "Максимум вариантов",
                    prefix + "[max_choices]",
                    q.max_choices,
                    (v) => (q.max_choices = v),
                    { type: "number", readonly: data.locked },
                );
                box.append(settings);
            }
            if (q.type === "scale")
                field(
                    box,
                    "Верхняя граница шкалы: 5 или 10",
                    prefix + "[scale_max]",
                    q.scale_max,
                    (v) => (q.scale_max = v),
                    { type: "number", readonly: data.locked },
                );
            if (["single", "multiple"].includes(q.type)) {
                box.append(
                    el(
                        "p",
                        "hint",
                        q.type === "single"
                            ? "От 2 до 6 вариантов. Квота — максимум выборов варианта; пустое поле означает отсутствие ограничения."
                            : "От 2 до 6 вариантов.",
                    ),
                );
                error(box, `questions.${i}.options`);
                q.options = Array.from(q.options || []);
                q.options.forEach((o, j) => {
                    const row = el("div", "option-row"),
                        op = `${prefix}[options][${j}]`;
                    if (o.id) hidden(row, op + "[id]", o.id);
                    field(
                        row,
                        `Вариант ${j + 1}`,
                        op + "[text]",
                        o.text,
                        (v) => (o.text = v),
                        { max: 128 },
                    );
                    if (q.type === "single")
                        field(
                            row,
                            "Квота",
                            op + "[quota]",
                            o.quota,
                            (v) => (o.quota = v || null),
                            { type: "number", readonly: data.locked },
                        );
                    else row.append(el("span"));
                    if (!data.locked)
                        button(row, "×", () => {
                            q.options.splice(j, 1);
                            draw();
                        });
                    box.append(row);
                });
                if (!data.locked && q.options.length < 6)
                    button(box, "＋ Вариант ответа", () => {
                        q.options.push({ text: "", quota: null });
                        draw();
                    });
            }
            root.append(box);
        });
    }
    document.querySelector("#add-question")?.addEventListener("click", () => {
        questions.push(defaults());
        draw();
        root.lastElementChild.scrollIntoView({
            behavior: "smooth",
            block: "center",
        });
    });
    draw();
})();
