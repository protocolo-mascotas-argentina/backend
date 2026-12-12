export function detectImageHasText(imageSrc, callback) {
    const img = new Image();
    img.src = imageSrc;

    img.onload = () => {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');

        const width = 300;
        const height = Math.floor((img.height / img.width) * width);
        canvas.width = width;
        canvas.height = height;

        ctx.drawImage(img, 0, 0, width, height);
        const imageData = ctx.getImageData(0, 0, width, height);

        const data = imageData.data;
        const grayscale = [];
        const colors = [];
        let whitePixels = 0;

        for (let i = 0; i < data.length; i += 4) {
            const r = data[i], g = data[i+1], b = data[i+2];
            const gray = 0.3 * r + 0.59 * g + 0.11 * b;
            grayscale.push(gray);
            colors.push([r, g, b]);

            if (r > 240 && g > 240 && b > 240) whitePixels++;
        }

        const totalPixels = width * height;

        const edgeThreshold = 50;
        const edgeData = [];
        const edgeMask = new Uint8ClampedArray(totalPixels);

        for (let y = 1; y < height - 1; y++) {
            for (let x = 1; x < width - 1; x++) {
                const i = y * width + x;
                const gx =
                    -grayscale[i - width - 1] - 2 * grayscale[i - 1] - grayscale[i + width - 1] +
                     grayscale[i - width + 1] + 2 * grayscale[i + 1] + grayscale[i + width + 1];
                const val = Math.abs(gx);
                edgeData.push(val);
                edgeMask[i] = val > edgeThreshold ? 255 : 0;
            }
        }

        const edgeCount = edgeData.reduce((acc, v) => acc + (v > edgeThreshold ? 1 : 0), 0);
        const edgeRatio = edgeCount / edgeData.length;

        const horizontalBands = 5;
        const bandHeight = Math.floor(height / horizontalBands);
        let horizontalHits = 0;

        for (let b = 0; b < horizontalBands; b++) {
            let bandEdgeCount = 0;

            for (let y = b * bandHeight; y < (b + 1) * bandHeight; y++) {
                for (let x = 1; x < width - 1; x++) {
                    const i = y * width + x;
                    const gx =
                        -grayscale[i - width - 1] - 2 * grayscale[i - 1] - grayscale[i + width - 1] +
                         grayscale[i - width + 1] + 2 * grayscale[i + 1] + grayscale[i + width + 1];
                    if (Math.abs(gx) > edgeThreshold) bandEdgeCount++;
                }
            }

            const bandRatio = bandEdgeCount / (bandHeight * width);

            const centerWeight = (b === 2) ? 1.5 : 1;
            if (bandRatio > 0.06 * centerWeight) {
                horizontalHits++;
            }
        }

        const blockSize = 10;
        const colorStdThreshold = 15;
        let uniformBlocks = 0;
        let totalBlocks = 0;

        for (let by = 0; by < height; by += blockSize) {
            for (let bx = 0; bx < width; bx += blockSize) {
                let blockValues = [];

                for (let y = by; y < by + blockSize && y < height; y++) {
                    for (let x = bx; x < bx + blockSize && x < width; x++) {
                        blockValues.push(grayscale[y * width + x]);
                    }
                }

                const avg = blockValues.reduce((a, b) => a + b, 0) / blockValues.length;
                const variance = blockValues.reduce((a, b) => a + Math.pow(b - avg, 2), 0) / blockValues.length;
                const std = Math.sqrt(variance);

                if (std < colorStdThreshold) {
                    uniformBlocks++;
                }
                totalBlocks++;
            }
        }

        const uniformRatio = uniformBlocks / totalBlocks;

        const colorBuckets = new Set();
        const colorTolerance = 24;

        for (const [r, g, b] of colors) {
            const key = `${Math.floor(r / colorTolerance)}-${Math.floor(g / colorTolerance)}-${Math.floor(b / colorTolerance)}`;
            colorBuckets.add(key);
        }

        const uniqueColorCount = colorBuckets.size;

        const whiteRatio = whitePixels / totalPixels;

        let score = 0;
        if (edgeRatio > 0.15) score++;
        if (horizontalHits >= 3) score++;
        if (uniformRatio > 0.5) score++;
        if (whiteRatio > 0.10) score++;
        if (uniqueColorCount < 50) score++;

        const hasText = score >= 3;

        console.log({
            edgeRatio,
            horizontalHits,
            uniformRatio,
            whiteRatio,
            uniqueColorCount,
            score,
            hasText,
        });

        // showDebugCanvas(canvas, edgeMask, width, height);

        callback(hasText);
    };
}

function showDebugCanvas(sourceCanvas, edgeMask, width, height) {

    const originalClone = sourceCanvas.cloneNode();
    originalClone.getContext('2d').drawImage(sourceCanvas, 0, 0);
    originalClone.style.border = '1px solid #ccc';
    originalClone.style.margin = '10px';
    originalClone.title = 'Imagen redimensionada usada para análisis';

    // Canvas de bordes
    const edgeCanvas = document.createElement('canvas');
    edgeCanvas.width = width;
    edgeCanvas.height = height;
    const edgeCtx = edgeCanvas.getContext('2d');
    const edgeImage = edgeCtx.createImageData(width, height);

    for (let i = 0; i < edgeMask.length; i++) {
        const val = edgeMask[i];
        edgeImage.data[i * 4 + 0] = val; // R
        edgeImage.data[i * 4 + 1] = val; // G
        edgeImage.data[i * 4 + 2] = val; // B
        edgeImage.data[i * 4 + 3] = 255; // A
    }

    edgeCtx.putImageData(edgeImage, 0, 0);
    edgeCanvas.style.border = '1px solid #ccc';
    edgeCanvas.style.margin = '10px';
    edgeCanvas.title = 'Detección de bordes (simulación de texto)';

    // Mostrar en DOM
    const containerId = 'text-debug-container';
    let container = document.getElementById(containerId);
    if (!container) {
        container = document.createElement('div');
        container.id = containerId;
        container.style.display = 'flex';
        container.style.gap = '20px';
        container.style.padding = '10px';
        container.style.marginTop = '20px';
        container.style.background = '#f9f9f9';
        container.style.border = '1px dashed #aaa';
        container.style.justifyContent = 'flex-start';
        container.style.alignItems = 'flex-start';
        container.innerHTML = `<strong style="width:100%">Visualización de análisis:</strong>`;
        document.body.appendChild(container);
    } else {
        container.innerHTML = `<strong style="width:100%">Visualización de análisis:</strong>`;
    }

    container.appendChild(originalClone);
    container.appendChild(edgeCanvas);
}
