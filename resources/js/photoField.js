import { optimizeImageFile } from "./imageOptimizer";

const pending = new Set();

/**
 * Reads the metadata a sighting needs from the photo the browser holds.
 *
 * ExifReader is loaded on demand: the tags are only ever read when someone
 * actually picks a photo, and no form pays for the parser up front.
 *
 * @returns {Promise<{latitude: number|null, longitude: number|null, takenAt: string|null}>}
 */
export async function readPhotoExif(file) {
    const empty = { latitude: null, longitude: null, takenAt: null };

    try {
        const ExifReader = (await import("exifreader")).default;
        const tags = await ExifReader.load(file, { expanded: true });

        const latitude = tags?.gps?.Latitude ?? null;
        const longitude = tags?.gps?.Longitude ?? null;
        const shotAt =
            tags?.exif?.DateTimeOriginal?.description ??
            tags?.exif?.DateTime?.description ??
            null;

        return {
            latitude: Number.isFinite(latitude) ? latitude : null,
            longitude: Number.isFinite(longitude) ? longitude : null,
            takenAt: exifDateToLocalInput(shotAt),
        };
    } catch (error) {
        return empty;
    }
}

/**
 * EXIF writes "2026:05:01 13:22:11"; a datetime-local input wants
 * "2026-05-01T13:22".
 */
function exifDateToLocalInput(value) {
    if (typeof value !== "string") {
        return null;
    }

    const parts = value.trim().split(" ");

    if (parts.length !== 2) {
        return null;
    }

    return `${parts[0].replace(/:/g, "-")}T${parts[1].substring(0, 5)}`;
}

function fieldOf(target) {
    if (!target) {
        return null;
    }

    return typeof target === "string" ? document.getElementById(target) : target;
}

/**
 * Guards and shrinks the single-photo field the sighting forms use.
 *
 * The coordinates are read from the original file and copied into hidden
 * inputs *before* the photo is re-encoded, because the re-encode drops EXIF —
 * that ordering is the whole point of this function.
 *
 * @returns {void}
 */
export function preparePhotoField(input, options = {}) {
    if (!input) {
        return;
    }

    const {
        maxSizeMb = 10,
        optimizeOverMb = 2,
        latitudeField = null,
        longitudeField = null,
        takenAtField = null,
        onExif = null,
    } = options;

    input.addEventListener("change", () => {
        const file = input.files && input.files[0];

        if (!file) {
            return;
        }

        if (file.size > maxSizeMb * 1024 * 1024) {
            input.value = "";

            if (window.Swal) {
                window.Swal.fire({
                    icon: "warning",
                    title: "La foto es demasiado pesada",
                    text: `Pesa ${(file.size / (1024 * 1024)).toFixed(1)}MB y el máximo es ${maxSizeMb}MB. Sacá la foto con menor resolución o achicala antes de subirla.`,
                    confirmButtonText: "Entendido",
                });
            }

            return;
        }

        const work = (async () => {
            const exif = await readPhotoExif(file);

            const latitude = fieldOf(latitudeField);
            const longitude = fieldOf(longitudeField);
            const takenAt = fieldOf(takenAtField);

            if (latitude && longitude && exif.latitude !== null && exif.longitude !== null) {
                latitude.value = exif.latitude;
                longitude.value = exif.longitude;
            }

            if (takenAt && exif.takenAt) {
                takenAt.value = exif.takenAt;
            }

            if (typeof onExif === "function") {
                onExif(exif);
            }

            if (file.size > optimizeOverMb * 1024 * 1024) {
                const optimized = await optimizeImageFile(file, {
                    optimizeOverBytes: optimizeOverMb * 1024 * 1024,
                });

                if (optimized !== file && input.files && input.files[0] === file) {
                    const transfer = new DataTransfer();
                    transfer.items.add(optimized);
                    input.files = transfer.files;
                }
            }
        })();

        pending.add(work);
        work.finally(() => pending.delete(work));
    });
}

/**
 * Resolves once every photo picked so far has been read and shrunk, so a fast
 * submit cannot send the untouched original.
 *
 * @returns {Promise<void>}
 */
export async function photoFieldReady() {
    await Promise.allSettled([...pending]);
}

export default preparePhotoField;
