/**
 * The team's page of a review list. Forms marked data-ajax are sent with fetch;
 * the server answers with a message and the page sections to swap in place,
 * so adding, removing or sending never reloads the page. Without JavaScript
 * the same forms post normally and redirect back.
 */
document.addEventListener("alpine:init", () => {
    window.Alpine.data("reviewListWorkbench", () => ({
        busy: false,

        async submit(event) {
            const form = event.target;

            if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-ajax") || this.busy) {
                return;
            }

            event.preventDefault();
            this.busy = true;
            const button = form.querySelector('[type="submit"]');
            button?.classList.add("dui-btn-disabled");

            try {
                const response = await fetch(form.action, {
                    method: "POST",
                    body: new FormData(form),
                    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
                });
                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    this.toast("error", Object.values(data.errors ?? {}).flat().join(" ") || data.message);
                    return;
                }

                if (!response.ok) {
                    this.toast("error", data.message || "No pudimos completar la acción. Probá de nuevo.");
                    return;
                }

                this.swap(data.sections ?? {});

                if (form.hasAttribute("data-reset") && data.level === "success") {
                    form.reset();
                }

                if (data.copied_link) {
                    await this.copy(data.copied_link);
                } else {
                    this.toast(data.level, data.message, data.pair_errors);
                }
            } catch (error) {
                this.toast("error", "Se perdió la conexión. Probá de nuevo.");
            } finally {
                this.busy = false;
                button?.classList.remove("dui-btn-disabled");
            }
        },

        swap(sections) {
            Object.entries(sections).forEach(([name, html]) => {
                const target = this.$root.querySelector(`[data-section="${name}"]`);

                if (target) {
                    target.innerHTML = html;
                }
            });
        },

        async copy(link) {
            try {
                await navigator.clipboard.writeText(link);
                this.toast("success", "Enlace copiado. Mandalo sólo a esa familia.");
            } catch (error) {
                window.Swal.fire({
                    title: "Enlace personal",
                    text: "Copialo y mandalo sólo a esa familia.",
                    input: "text",
                    inputValue: link,
                    inputAttributes: { readonly: true },
                    confirmButtonText: "Listo",
                });
            }
        },

        toast(level, message, problems = []) {
            const details = (problems ?? []).length ? `<ul style="text-align:left;margin-top:.5rem">${problems.map((p) => `<li>${this.escape(p)}</li>`).join("")}</ul>` : "";

            window.Swal.fire({
                icon: level === "success" ? "success" : "error",
                title: this.escape(message ?? ""),
                html: details || undefined,
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: details ? 6000 : 2500,
                timerProgressBar: true,
            });
        },

        escape(text) {
            const element = document.createElement("span");
            element.textContent = text;

            return element.innerHTML;
        },
    }));
});

/**
 * Vote buttons on a list's pairs (guest view and the team's page). The server
 * answers with the pair's vote box, rendered again with the viewer's vote.
 */
document.addEventListener("submit", async (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-vote")) {
        return;
    }

    event.preventDefault();
    const box = form.closest("[data-votes]");
    box?.querySelectorAll("button").forEach((button) => button.classList.add("dui-btn-disabled"));

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
        });
        const data = await response.json().catch(() => ({}));

        if (data.html && box) {
            box.outerHTML = data.html;
        }

        if (!response.ok) {
            window.Swal.fire({ icon: "error", title: data.message || "No pudimos registrar tu voto.", toast: true, position: "top-end", showConfirmButton: false, timer: 2500 });
        }
    } catch (error) {
        box?.querySelectorAll("button").forEach((button) => button.classList.remove("dui-btn-disabled"));
        window.Swal.fire({ icon: "error", title: "Se perdió la conexión. Probá de nuevo.", toast: true, position: "top-end", showConfirmButton: false, timer: 2500 });
    }
});
