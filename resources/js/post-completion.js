/**
 * "Completá tu publicación": each card saves in the background, so answers
 * picked on the other cards are not lost to a page reload. The page keeps
 * the count of what is still missing; a saved card folds into a short
 * confirmation. Without JavaScript the forms post and the page reloads.
 */
document.addEventListener("alpine:init", () => {
    window.Alpine.data("postCompletion", (initialGaps) => ({
        remaining: initialGaps.length,

        get summary() {
            return this.remaining === 1 ? "Falta un dato" : `Faltan ${this.remaining} datos`;
        },

        onSaved(event) {
            this.remaining = event.detail.gaps.length;
        },
    }));

    window.Alpine.data("completionCard", (initial = {}) => ({
        ...initial,
        saving: false,
        saved: false,
        failed: false,

        async submit(event) {
            const form = event.target;

            this.clearErrors(form);
            this.saving = true;
            this.failed = false;

            try {
                const { data } = await window.axios.post(form.action, new FormData(form), {
                    headers: { Accept: "application/json" },
                });
                this.saved = true;
                this.$dispatch("completion-saved", data);
            } catch (error) {
                if (error.response?.status === 422) {
                    this.showErrors(form, error.response.data.errors ?? {});
                } else {
                    this.failed = true;
                }
            } finally {
                this.saving = false;
            }
        },

        clearErrors(form) {
            form.querySelectorAll("[data-server-error], [data-client-error]").forEach((node) => node.remove());
        },

        showErrors(form, errors) {
            Object.entries(errors).forEach(([field, messages]) => {
                const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
                const holder = form.querySelector(`[data-field="${CSS.escape(field)}"]`) ?? input?.parentElement ?? form;
                const message = document.createElement("p");

                message.dataset.clientError = "";
                message.className = "mt-2 text-sm font-medium text-red-600 dark:text-red-400";
                message.textContent = messages[0];
                holder.appendChild(message);
            });

            form.querySelector("[data-client-error]")?.scrollIntoView({ behavior: "smooth", block: "center" });
        },
    }));
});
