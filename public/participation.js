(() => {
    const form = document.querySelector("#participation"),
        button = document.querySelector("#finish");
    function update() {
        let valid = true;
        for (const q of form.querySelectorAll(".public-question")) {
            const type = q.dataset.type,
                required = q.dataset.required === "1";
            if (type === "single" || type === "multiple") {
                const n = q.querySelectorAll(
                    "input:checked:not(:disabled)",
                ).length;
                if (type === "single" && required && n !== 1) valid = false;
                if (
                    type === "multiple" &&
                    (n || required) &&
                    (n < Number(q.dataset.min) || n > Number(q.dataset.max))
                )
                    valid = false;
            } else {
                const value = q.querySelector("select,textarea").value.trim();
                if (required && !value) valid = false;
            }
        }
        button.disabled = !valid;
        document.querySelector("#completion-hint").textContent = valid
            ? "Всё готово. Можно отправить ответы."
            : "Ответьте на обязательные вопросы и проверьте число выбранных вариантов.";
    }
    form.addEventListener("input", update);
    form.addEventListener("change", update);
    form.addEventListener("submit", () => {
        button.disabled = true;
    });
    update();
})();
