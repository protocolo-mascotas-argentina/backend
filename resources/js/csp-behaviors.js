/**
 * Small behaviours that used to live in inline event handlers (onclick="…",
 * onsubmit="return confirm(…)"), which a Content-Security-Policy without
 * 'unsafe-inline' refuses to run. Markup opts in with data attributes and these
 * delegated listeners do the work, so they also cover elements added later.
 * Confirmations (`data-confirm` on a form or its submit button) are handled by
 * the SweetAlert listener in app.js.
 *
 *   <select data-autosubmit>                  submits its form on change
 *   <a data-submit-form>                      submits the closest form (logout links)
 *   <input data-select-on-click>              selects its text on click
 *   <button data-print>                       opens the print dialog
 *   <button data-reload>                      reloads the page
 *   <button data-click-target="#id">          clicks another element (hidden file inputs)
 *   <button data-fill-target="#id" data-fill-value="…">   writes a value into a field
 *   <input data-digits="4">                   keeps only up to N digits
 *   <img data-hide-parent-on-error>           hides its parent when the image fails
 */

document.addEventListener("click", (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const submitter = event.target.closest("[data-submit-form]");
    if (submitter) {
        event.preventDefault();
        const form = submitter.closest("form");
        // requestSubmit fires "submit", so listeners (push.js drops this
        // device's push subscription on logout) still run.
        if (form && typeof form.requestSubmit === "function") {
            form.requestSubmit();
        } else {
            form?.submit();
        }
        return;
    }

    const selectable = event.target.closest("[data-select-on-click]");
    if (selectable) {
        selectable.select();
        return;
    }

    if (event.target.closest("[data-print]")) {
        event.preventDefault();
        window.print();
        return;
    }

    if (event.target.closest("[data-reload]")) {
        event.preventDefault();
        window.location.reload();
        return;
    }

    const clicker = event.target.closest("[data-click-target]");
    if (clicker) {
        document.querySelector(clicker.dataset.clickTarget)?.click();
        return;
    }

    const filler = event.target.closest("[data-fill-target]");
    if (filler) {
        const field = document.querySelector(filler.dataset.fillTarget);
        if (field) {
            field.value = filler.dataset.fillValue ?? "";
            field.dispatchEvent(new Event("input", { bubbles: true }));
        }
    }
});

document.addEventListener("change", (event) => {
    const field = event.target;

    if (field instanceof Element && field.matches("[data-autosubmit]")) {
        field.form?.submit();
    }
});

document.addEventListener("input", (event) => {
    const field = event.target;

    if (field instanceof HTMLInputElement && field.matches("[data-digits]")) {
        const max = parseInt(field.dataset.digits, 10) || undefined;
        field.value = field.value.replace(/[^0-9]/g, "").slice(0, max);
    }
});

document.addEventListener(
    "error",
    (event) => {
        const image = event.target;

        if (
            image instanceof HTMLImageElement &&
            image.matches("[data-hide-parent-on-error]") &&
            image.parentElement
        ) {
            image.parentElement.style.display = "none";
        }
    },
    true,
);
