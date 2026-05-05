import { productPixelSize, toRadians } from './geometry';

const glyphs = {
    outlet: 'WC',
    light: 'LP',
    sensor: 'SN',
    camera: 'CAM',
    cabinet: 'MK',
    charger: 'EV',
    router: 'RT',
    trunking: 'KG',
    box: 'OBJ',
};

const palette = {
    outlet: '#31d0aa',
    light: '#f1b457',
    sensor: '#8cc7ff',
    camera: '#f07167',
    cabinet: '#d7d2c8',
    charger: '#b9e769',
    router: '#a99cff',
    trunking: '#f1b457',
    box: '#31d0aa',
};

export function createRenderer(canvas) {
    const ctx = canvas.getContext('2d');
    const viewport = { scale: 1, x: 0, y: 0 };
    let size = { width: 1, height: 1, dpr: 1 };

    function resize() {
        const rect = canvas.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        size = {
            width: Math.max(1, rect.width),
            height: Math.max(1, rect.height),
            dpr,
        };
        canvas.width = Math.floor(size.width * dpr);
        canvas.height = Math.floor(size.height * dpr);
    }

    function fitToImage(image) {
        const imageWidth = image.naturalWidth || 1;
        const imageHeight = image.naturalHeight || 1;
        const scale = Math.min(size.width / imageWidth, size.height / imageHeight) * 0.92;
        viewport.scale = clampScale(scale);
        viewport.x = (size.width - imageWidth * viewport.scale) / 2;
        viewport.y = (size.height - imageHeight * viewport.scale) / 2;
    }

    function eventPoint(event) {
        const rect = canvas.getBoundingClientRect();

        return {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top,
        };
    }

    function screenToWorld(point) {
        // Canvas screen pixels are converted back into original image pixels.
        // The original image coordinate system remains the saved source of truth.
        return {
            x: (point.x - viewport.x) / viewport.scale,
            y: (point.y - viewport.y) / viewport.scale,
        };
    }

    function zoomAt(point, factor) {
        const before = screenToWorld(point);
        viewport.scale = clampScale(viewport.scale * factor);
        viewport.x = point.x - before.x * viewport.scale;
        viewport.y = point.y - before.y * viewport.scale;
    }

    function panBy(dx, dy) {
        viewport.x += dx;
        viewport.y += dy;
    }

    function render(state, image) {
        ctx.setTransform(size.dpr, 0, 0, size.dpr, 0, 0);
        ctx.clearRect(0, 0, size.width, size.height);

        if (!image.complete || !image.naturalWidth) {
            drawLoading();
            return;
        }

        ctx.save();
        ctx.translate(viewport.x, viewport.y);
        ctx.scale(viewport.scale, viewport.scale);

        drawImageSurface(image);
        drawCalibration(state.calibration, '#f1b457');
        drawCalibration(state.calibrationDraft, '#31d0aa');

        for (const placedProduct of state.placedProducts) {
            drawPlacedProduct(placedProduct, state.calibration, placedProduct.id === state.selectedId);
        }

        ctx.restore();
    }

    function drawLoading() {
        ctx.fillStyle = '#d7d2c8';
        ctx.font = '700 14px Inter, ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('Tekening laden...', 24, 32);
    }

    function drawImageSurface(image) {
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.36)';
        ctx.shadowBlur = 28 / viewport.scale;
        ctx.shadowOffsetY = 12 / viewport.scale;
        ctx.fillStyle = '#f7f2e8';
        ctx.fillRect(0, 0, image.naturalWidth, image.naturalHeight);
        ctx.shadowColor = 'transparent';
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(image, 0, 0);
        ctx.strokeStyle = 'rgba(21, 23, 25, 0.5)';
        ctx.lineWidth = 1 / viewport.scale;
        ctx.strokeRect(0, 0, image.naturalWidth, image.naturalHeight);
        ctx.restore();
    }

    function drawCalibration(calibration, color) {
        if (!calibration) {
            return;
        }

        const startX = calibration.startX ?? calibration.start_x;
        const startY = calibration.startY ?? calibration.start_y;
        const endX = calibration.endX ?? calibration.end_x;
        const endY = calibration.endY ?? calibration.end_y;

        ctx.save();
        ctx.strokeStyle = color;
        ctx.fillStyle = color;
        ctx.lineWidth = 2.5 / viewport.scale;
        ctx.setLineDash([9 / viewport.scale, 6 / viewport.scale]);
        ctx.beginPath();
        ctx.moveTo(startX, startY);
        ctx.lineTo(endX, endY);
        ctx.stroke();
        ctx.setLineDash([]);
        drawPoint(startX, startY, color);
        drawPoint(endX, endY, color);
        ctx.restore();
    }

    function drawPoint(x, y, color) {
        ctx.beginPath();
        ctx.arc(x, y, 5 / viewport.scale, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();
        ctx.strokeStyle = 'rgba(0, 0, 0, 0.58)';
        ctx.lineWidth = 1.5 / viewport.scale;
        ctx.stroke();
    }

    function drawPlacedProduct(placedProduct, calibration, selected) {
        if (!calibration) {
            return;
        }

        const sizePx = productPixelSize(placedProduct, calibration);
        const color = palette[placedProduct.icon] ?? palette.box;
        const width = Math.max(sizePx.width, 1);
        const height = Math.max(sizePx.height, 1);

        ctx.save();
        ctx.translate(placedProduct.x, placedProduct.y);
        ctx.rotate(toRadians(placedProduct.rotationDegrees ?? 0));

        roundedRect(ctx, -width / 2, -height / 2, width, height, Math.min(width, height) * 0.14);
        ctx.fillStyle = hexToRgba(color, 0.2);
        ctx.fill();
        ctx.strokeStyle = selected ? '#ffffff' : color;
        ctx.lineWidth = selected ? 3 / viewport.scale : 2 / viewport.scale;
        ctx.stroke();

        const screenWidth = width * viewport.scale;
        const screenHeight = height * viewport.scale;
        if (screenWidth >= 24 && screenHeight >= 18) {
            ctx.fillStyle = '#ffffff';
            ctx.font = `800 ${Math.min(13 / viewport.scale, height * 0.34)}px Inter, ui-sans-serif, system-ui, sans-serif`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(glyphs[placedProduct.icon] ?? glyphs.box, 0, 0, width * 0.84);
        }

        if (selected) {
            drawSelectionHandles(width, height);
        }

        ctx.restore();
    }

    function drawSelectionHandles(width, height) {
        const handle = 7 / viewport.scale;
        const positions = [
            [-width / 2, -height / 2],
            [width / 2, -height / 2],
            [width / 2, height / 2],
            [-width / 2, height / 2],
        ];

        ctx.fillStyle = '#ffffff';
        ctx.strokeStyle = '#101114';
        ctx.lineWidth = 1.5 / viewport.scale;

        for (const [x, y] of positions) {
            ctx.beginPath();
            ctx.rect(x - handle / 2, y - handle / 2, handle, handle);
            ctx.fill();
            ctx.stroke();
        }
    }

    return {
        viewport,
        resize,
        fitToImage,
        eventPoint,
        screenToWorld,
        zoomAt,
        panBy,
        render,
    };
}

function roundedRect(ctx, x, y, width, height, radius) {
    const r = Math.max(0, Math.min(radius, width / 2, height / 2));

    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + width - r, y);
    ctx.quadraticCurveTo(x + width, y, x + width, y + r);
    ctx.lineTo(x + width, y + height - r);
    ctx.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
    ctx.lineTo(x + r, y + height);
    ctx.quadraticCurveTo(x, y + height, x, y + height - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
}

function hexToRgba(hex, alpha) {
    const normalized = hex.replace('#', '');
    const value = Number.parseInt(normalized, 16);
    const red = (value >> 16) & 255;
    const green = (value >> 8) & 255;
    const blue = value & 255;

    return `rgba(${red}, ${green}, ${blue}, ${alpha})`;
}

function clampScale(scale) {
    return Math.min(Math.max(scale, 0.05), 12);
}
