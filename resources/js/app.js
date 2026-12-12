// import 'core-js/stable';  // Removed - targeting modern browsers only (Chrome 90+, Firefox 88+, Safari 14+)
import "./bootstrap";

import "@yaireo/tagify/dist/tagify.css";

import Alpine from "alpinejs";
import Swal from "sweetalert2/dist/sweetalert2.esm.min.js";
import "sweetalert2/dist/sweetalert2.min.css";
import iro from "@jaames/iro";
import { CountUp } from "countup.js";
import Tagify from "@yaireo/tagify";
import List from "list.js";
import html2canvas from "html2canvas";
import initPetHistory from "./petHistory";
import { optimizeImageFile } from "./imageOptimizer";
import { photoFieldReady, preparePhotoField, readPhotoExif } from "./photoField";
import "./review-list-workbench";
import "./matching-showcase";
import "./case-review";
import "./csp-behaviors";
import "./post-completion";
import "./push";

window.Alpine = Alpine;
window.Swal = Swal;
window.iro = iro;
window.CountUp = CountUp;
window.Tagify = Tagify;
window.List = List;
window.html2canvas = html2canvas;
window.optimizeImageFile = optimizeImageFile;
window.preparePhotoField = preparePhotoField;
window.photoFieldReady = photoFieldReady;
window.readPhotoExif = readPhotoExif;

window.appGlobalsReady = true;
document.dispatchEvent(new CustomEvent("app:globals-ready"));

if (typeof window.route !== "function") {
    let ziggyLoader = null;

    const loadZiggyRoute = async () => {
        if (!ziggyLoader) {
            ziggyLoader = Promise.all([
                import("ziggy-js"),
                import("./ziggy"),
            ]);
        }

        return ziggyLoader;
    };

    window.route = async (name, params, absolute) => {
        const [{ route: ziggyRoute }, { Ziggy }] = await loadZiggyRoute();

        return ziggyRoute(name, params, absolute, Ziggy);
    };
}

// Initialize pet browsing history store
initPetHistory();

// Alpine.js component for comment items (used in floating-comments and admin comments)
Alpine.data(
    "commentItem",
    (
        id,
        initialText,
        commentUserId,
        currentUserId,
        initialEditedAt = null,
    ) => ({
        commentId: id,
        commentText: initialText,
        editedText: initialText,
        editing: false,
        editedAt: initialEditedAt,

        startEdit() {
            this.editing = true;
            this.editedText = this.commentText;
        },

        cancelEdit() {
            this.editing = false;
            this.editedText = this.commentText;
        },

        saveEdit() {
            const element = this.$el;
            const csrfToken = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content");
            const params = {
                _token: csrfToken,
                comment: this.editedText,
                _method: "PATCH",
            };

            fetch(`/admin/comentario/${this.commentId}`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify(params),
            })
                .then((response) => {
                    if (!response.ok) {
                        return response.json().then((err) => {
                            throw new Error(err.error || "Error al guardar");
                        });
                    }
                    return response.json();
                })
                .then((data) => {
                    this.commentText = data.comment.comment;
                    this.editedAt = data.comment.edited_at;
                    this.editing = false;

                    const timestampEl =
                        element.querySelector(".comment-timestamp");
                    if (timestampEl && data.comment.edited_at) {
                        timestampEl.innerHTML = `hace un momento <span class="italic">(editado ${data.comment.edited_at})</span>`;
                    }

                    Swal.fire({
                        icon: "success",
                        title: "Comentario actualizado",
                        toast: true,
                        position: "top-end",
                        showConfirmButton: false,
                        timer: 2000,
                    });
                })
                .catch((err) => {
                    Swal.fire(
                        "Error",
                        err.message || "No se pudo guardar el comentario",
                        "error",
                    );
                });
        },

        deleteComment() {
            const csrfToken = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content");
            Swal.fire({
                title: "¿Eliminar comentario?",
                text: "Esta acción no se puede deshacer",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#ef4444",
                cancelButtonColor: "#6b7280",
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar",
            }).then((result) => {
                if (result.isConfirmed) {
                    const element = this.$el;
                    fetch(`/admin/comentario/${this.commentId}`, {
                        method: "DELETE",
                        headers: {
                            "Content-Type": "application/json",
                            Accept: "application/json",
                            "X-CSRF-TOKEN": csrfToken,
                        },
                    })
                        .then((response) => {
                            if (!response.ok)
                                throw new Error("Error al eliminar");
                            return response.json();
                        })
                        .then(() => {
                            element.remove();
                            window.dispatchEvent(
                                new CustomEvent("comment-deleted"),
                            );
                            Swal.fire({
                                icon: "success",
                                title: "Comentario eliminado",
                                toast: true,
                                position: "top-end",
                                showConfirmButton: false,
                                timer: 2000,
                            });
                        })
                        .catch(() => {
                            Swal.fire(
                                "Error",
                                "No se pudo eliminar el comentario",
                                "error",
                            );
                        });
                }
            });
        },
    }),
);

// Also expose as global function for backward compatibility with dynamically created elements
window.commentItem = function (
    id,
    initialText,
    commentUserId,
    currentUserId,
    initialEditedAt = null,
) {
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute("content");
    return {
        commentId: id,
        commentText: initialText,
        editedText: initialText,
        editing: false,
        editedAt: initialEditedAt,

        startEdit() {
            this.editing = true;
            this.editedText = this.commentText;
        },

        cancelEdit() {
            this.editing = false;
            this.editedText = this.commentText;
        },

        saveEdit() {
            const element = this.$el;
            fetch(`/admin/comentario/${this.commentId}`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    _token: csrfToken,
                    comment: this.editedText,
                    _method: "PATCH",
                }),
            })
                .then((response) =>
                    response.ok
                        ? response.json()
                        : response.json().then((err) => {
                              throw new Error(err.error || "Error");
                          }),
                )
                .then((data) => {
                    this.commentText = data.comment.comment;
                    this.editedAt = data.comment.edited_at;
                    this.editing = false;
                    const timestampEl =
                        element.querySelector(".comment-timestamp");
                    if (timestampEl && data.comment.edited_at) {
                        timestampEl.innerHTML = `hace un momento <span class="italic">(editado ${data.comment.edited_at})</span>`;
                    }
                    Swal.fire({
                        icon: "success",
                        title: "Comentario actualizado",
                        toast: true,
                        position: "top-end",
                        showConfirmButton: false,
                        timer: 2000,
                    });
                })
                .catch((err) =>
                    Swal.fire(
                        "Error",
                        err.message || "No se pudo guardar",
                        "error",
                    ),
                );
        },

        deleteComment() {
            Swal.fire({
                title: "¿Eliminar comentario?",
                text: "Esta acción no se puede deshacer",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#ef4444",
                cancelButtonColor: "#6b7280",
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar",
            }).then((result) => {
                if (result.isConfirmed) {
                    const element = this.$el;
                    fetch(`/admin/comentario/${this.commentId}`, {
                        method: "DELETE",
                        headers: {
                            "Content-Type": "application/json",
                            Accept: "application/json",
                            "X-CSRF-TOKEN": csrfToken,
                        },
                    })
                        .then((response) =>
                            response.ok ? response.json() : Promise.reject(),
                        )
                        .then(() => {
                            element.remove();
                            window.dispatchEvent(
                                new CustomEvent("comment-deleted"),
                            );
                            Swal.fire({
                                icon: "success",
                                title: "Comentario eliminado",
                                toast: true,
                                position: "top-end",
                                showConfirmButton: false,
                                timer: 2000,
                            });
                        })
                        .catch(() =>
                            Swal.fire("Error", "No se pudo eliminar", "error"),
                        );
                }
            });
        },
    };
};

// Inline tag picker on a pet profile, for staff with the "update pet tags"
// permission. Typing filters the existing vocabulary and only a tag that is
// already in it can be committed, so the field suggests rather than creates.
Alpine.data("petTagEditor", (config) => ({
    tags: [...config.tags],
    saved: [...config.tags],
    available: [...config.available],
    query: "",
    open: false,
    highlighted: 0,
    editing: false,
    saving: false,
    error: "",

    get dirty() {
        return this.tags.join("\u0000") !== this.saved.join("\u0000");
    },

    // Everything in the vocabulary that is not already on this pet.
    get selectable() {
        const applied = this.tags.map((tag) => tag.toLowerCase());

        return this.available.filter(
            (tag) => !applied.includes(tag.toLowerCase()),
        );
    },

    get matches() {
        const query = this.query.trim().toLowerCase();

        if (query === "") {
            return this.selectable;
        }

        return this.selectable.filter((tag) =>
            tag.toLowerCase().includes(query),
        );
    },

    toggle() {
        this.editing = !this.editing;
        this.error = "";

        if (this.editing) {
            this.$nextTick(() => this.$refs.input?.focus());
        } else {
            this.closeList();
        }
    },

    openList() {
        this.open = true;
        this.highlighted = 0;
    },

    closeList() {
        this.open = false;
    },

    move(offset) {
        if (!this.open) {
            this.openList();

            return;
        }

        const count = this.matches.length;

        if (count === 0) {
            return;
        }

        this.highlighted = (this.highlighted + offset + count) % count;
    },

    // Enter takes the highlighted suggestion, or an exact name if one was typed
    // in full. Anything else is not in the vocabulary and is refused.
    commit() {
        const highlighted = this.matches[this.highlighted];

        if (highlighted) {
            this.add(highlighted);

            return;
        }

        const typed = this.query.trim().toLowerCase();
        const exact = this.selectable.find(
            (tag) => tag.toLowerCase() === typed,
        );

        if (exact) {
            this.add(exact);

            return;
        }

        if (typed !== "") {
            this.error = "Solo se pueden aplicar etiquetas ya existentes.";
        }
    },

    add(tag) {
        if (this.tags.length >= config.max) {
            this.error = `No se pueden aplicar más de ${config.max} etiquetas.`;

            return;
        }

        if (!this.available.includes(tag)) {
            this.error = "Solo se pueden aplicar etiquetas ya existentes.";

            return;
        }

        if (
            !this.tags.some(
                (existing) => existing.toLowerCase() === tag.toLowerCase(),
            )
        ) {
            this.tags.push(tag);
        }

        this.query = "";
        this.highlighted = 0;
        this.error = "";
        this.$nextTick(() => this.$refs.input?.focus());
    },

    remove(tag) {
        this.tags = this.tags.filter((existing) => existing !== tag);
        this.error = "";
    },

    async save() {
        this.saving = true;
        this.error = "";
        this.closeList();

        try {
            const response = await fetch(config.endpoint, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({ tags: this.tags }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 403) {
                throw new Error(
                    "Solo usuarios con permisos pueden cambiar las etiquetas.",
                );
            }

            if (!response.ok) {
                throw new Error(data.message || "No se pudieron guardar las etiquetas.");
            }

            this.tags = data.tags;
            this.saved = [...data.tags];
            this.editing = false;

            if (window.Swal) {
                window.Swal.fire({
                    toast: true,
                    position: "top-end",
                    icon: "success",
                    title: data.message,
                    showConfirmButton: false,
                    timer: 2500,
                });
            }
        } catch (error) {
            this.error = error.message;
        } finally {
            this.saving = false;
        }
    },
}));

/**
 * Confirmación de acciones sin `window.confirm`: cualquier formulario con
 * `data-confirm` (o enviado por un botón con `data-confirm`) abre SweetAlert y
 * sólo se envía si la persona acepta.
 *
 * Atributos opcionales: `data-confirm-title`, `data-confirm-button`,
 * `data-confirm-icon` (warning por defecto).
 */
document.addEventListener("submit", (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const source = event.submitter?.dataset.confirm ? event.submitter : form;

    if (!source.dataset.confirm) {
        return;
    }

    if (form.dataset.confirmed === "true") {
        delete form.dataset.confirmed;

        return;
    }

    event.preventDefault();

    if (!window.Swal) {
        form.dataset.confirmed = "true";
        HTMLFormElement.prototype.submit.call(form);

        return;
    }

    window.Swal.fire({
        title: source.dataset.confirmTitle || "¿Confirmás?",
        text: source.dataset.confirm,
        icon: source.dataset.confirmIcon || "warning",
        showCancelButton: true,
        confirmButtonText: source.dataset.confirmButton || "Sí, continuar",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#f97316",
        cancelButtonColor: "#6b7280",
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            form.dataset.confirmed = "true";
            HTMLFormElement.prototype.submit.call(form);
        }
    });
});

Alpine.start();
