/**
 * Shrinks a photo in the browser before it is uploaded.
 *
 * Phone cameras produce 4-6MB files that crawl over a mobile uplink and get
 * re-encoded server side anyway, so a slow upload buys nothing. Files already
 * under `optimizeOverBytes`, non-images and anything the canvas cannot handle
 * are returned untouched.
 *
 * EXIF is lost in the re-encode, so never use this where the server reads GPS
 * from the file itself.
 */
export async function optimizeImageFile(
    file,
    {
        optimizeOverBytes = 2 * 1024 * 1024,
        maxDimension = 2000,
        quality = 0.82,
        fallbackQuality = 0.7,
    } = {},
) {
    if (
        !file ||
        !/^image\/(jpe?g|png|webp)$/i.test(file.type) ||
        file.size <= optimizeOverBytes
    ) {
        return file;
    }

    try {
        const dataUrl = await new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });

        const image = await new Promise((resolve, reject) => {
            const element = new Image();
            element.onload = () => resolve(element);
            element.onerror = reject;
            element.src = dataUrl;
        });

        let width = image.naturalWidth;
        let height = image.naturalHeight;

        if (width > maxDimension || height > maxDimension) {
            const scale = maxDimension / Math.max(width, height);
            width = Math.round(width * scale);
            height = Math.round(height * scale);
        }

        const canvas = document.createElement("canvas");
        canvas.width = width;
        canvas.height = height;
        canvas.getContext("2d").drawImage(image, 0, 0, width, height);

        let blob = await new Promise((resolve) =>
            canvas.toBlob(resolve, "image/jpeg", quality),
        );

        if (blob && blob.size > optimizeOverBytes) {
            const leaner = await new Promise((resolve) =>
                canvas.toBlob(resolve, "image/jpeg", fallbackQuality),
            );

            if (leaner && leaner.size < blob.size) {
                blob = leaner;
            }
        }

        if (!blob || blob.size >= file.size) {
            return file;
        }

        return new File([blob], file.name.replace(/\.[^.]+$/, "") + ".jpg", {
            type: "image/jpeg",
            lastModified: Date.now(),
        });
    } catch (error) {
        return file;
    }
}

export default optimizeImageFile;
