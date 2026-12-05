export function filterProducts(products, search, selectedCategory) {
    const term = search.trim().toLowerCase();

    return products.filter((product) => {
        if (selectedCategory !== 'all' && String(product.category_id) !== String(selectedCategory)) {
            return false;
        }
        if (term === '') return true;

        return (
            product.display_name.toLowerCase().includes(term) ||
            (product.sku && product.sku.toLowerCase().includes(term)) ||
            (product.barcode && product.barcode.toLowerCase().includes(term))
        );
    });
}

export function findProductByCode(products, code) {
    return products.find((product) => product.barcode === code || product.sku === code);
}
