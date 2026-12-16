export function supplierProductMatches(product, supplier, currency, variant) {
    if (![supplier, currency, variant].every(value => /^[1-9]\d*$/.test(String(value ?? "")))) return false;
    return Boolean(product && typeof product.public_id === "string" &&
        /^[0-9A-HJKMNP-TV-Z]{26}$/i.test(product.public_id) &&
        String(product.supplier_profile_id) === String(supplier) &&
        String(product.currency_id) === String(currency) &&
        String(product.product_variant_id) === String(variant) &&
        typeof product.unit === "string" && product.unit.trim() !== "" &&
        product.unit.length <= 40);
}

// Do not silently downgrade managed stock when a line is not mapped.
// The backend repeats eligibility/mapping checks and reserves stock only on issue.
export function buildSupplierOrderLines(lines, mode, mappings, supplier, currency) {
    if (!Array.isArray(lines) || !lines.length || !["manual", "managed"].includes(mode)) return null;
    if (!lines.every(line => Number.isSafeInteger(line.quantity_milli) && line.quantity_milli > 0 &&
        line.quantity_milli <= 1000000000 && /^\d{1,7}(?:\.\d{1,6})?$/.test(String(line.unit_price)) &&
        Number(line.unit_price) <= 1000000)) return null;
    if (mode === "manual") return lines.map(line => ({
        purchase_request_line_id: line.purchase_request_line_id,
        quantity_milli: line.quantity_milli,
        unit_price: line.unit_price,
        supplier_product_public_id: null, supplier_unit: null,
    }));
    const result = [];
    for (const line of lines) {
        const product = mappings[line.purchase_request_line_id];
        if (!supplierProductMatches(product, supplier, currency, line.product_variant_id)) return null;
        result.push({
            purchase_request_line_id: line.purchase_request_line_id,
            quantity_milli: line.quantity_milli,
            unit_price: line.unit_price,
            supplier_product_public_id: product.public_id,
            supplier_unit: product.unit,
        });
    }
    return result;
}
