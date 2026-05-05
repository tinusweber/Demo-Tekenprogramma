const euroFormatter = new Intl.NumberFormat('nl-NL', {
    style: 'currency',
    currency: 'EUR',
});

export function formatEuro(value) {
    return euroFormatter.format(Number(value) || 0);
}

export function buildMaterialSummary(placedProducts) {
    const grouped = new Map();

    for (const placedProduct of placedProducts) {
        const key = placedProduct.productId ?? `unknown-${placedProduct.productName ?? placedProduct.id}`;
        const unitPrice = Number(placedProduct.unitPrice) || 0;

        if (!grouped.has(key)) {
            grouped.set(key, {
                key,
                productId: placedProduct.productId,
                name: placedProduct.productName || placedProduct.label || 'Onbekend product',
                quantity: 0,
                unitPrice,
                totalPrice: 0,
            });
        }

        const row = grouped.get(key);
        row.quantity += 1;
        row.totalPrice += unitPrice;
    }

    const rows = [...grouped.values()].sort((a, b) => a.name.localeCompare(b.name, 'nl'));

    return {
        rows,
        itemCount: placedProducts.length,
        uniqueCount: rows.length,
        totalPrice: rows.reduce((sum, row) => sum + row.totalPrice, 0),
    };
}
