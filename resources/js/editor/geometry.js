export function clamp(value, min, max) {
    return Math.min(Math.max(value, min), max);
}

export function distance(a, b) {
    return Math.hypot(b.x - a.x, b.y - a.y);
}

export function productPixelSize(placedProduct, calibration) {
    const pixelsPerCm = calibration?.pixelsPerCm ?? 1;

    return {
        width: placedProduct.widthCm * pixelsPerCm,
        height: placedProduct.heightCm * pixelsPerCm,
    };
}

export function hitTestPlacedProduct(placedProduct, calibration, point) {
    const size = productPixelSize(placedProduct, calibration);
    const angle = toRadians(-(placedProduct.rotationDegrees ?? 0));
    const dx = point.x - placedProduct.x;
    const dy = point.y - placedProduct.y;

    const localX = dx * Math.cos(angle) - dy * Math.sin(angle);
    const localY = dx * Math.sin(angle) + dy * Math.cos(angle);

    return Math.abs(localX) <= size.width / 2 && Math.abs(localY) <= size.height / 2;
}

export function snapLineEnd(start, end, segments = 8) {
    const dx = end.x - start.x;
    const dy = end.y - start.y;
    const length = Math.hypot(dx, dy);

    if (length === 0) {
        return { ...end };
    }

    const segmentAngle = (Math.PI * 2) / segments;
    const snappedAngle = Math.round(Math.atan2(dy, dx) / segmentAngle) * segmentAngle;

    return {
        x: start.x + Math.cos(snappedAngle) * length,
        y: start.y + Math.sin(snappedAngle) * length,
    };
}

export function toRadians(degrees) {
    return (degrees * Math.PI) / 180;
}
