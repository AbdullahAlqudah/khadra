export function canManageSupplier(workspace, canManage) {
    return Boolean(
        canManage
        && workspace?.type === "partner"
        && workspace.operational === true
        && Array.isArray(workspace.activities)
        && workspace.activities.some(
            activity => activity.code === "supplier"
                && activity.operational === true
        )
    );
}

export function emptySupplierProduct() {
    return {
        sku: "",
        product_variant_id: null,
        name_ar: "",
        name_en: "",
        description: "",
        unit: "",
        currency_id: "",
        unit_price: "",
        available_quantity: "0",
        minimum_order_quantity: "1",
        lead_time_days: "0",
        status: "draft",
    };
}

export function validSupplierProduct(product) {
    const decimal = (value, places, minimum) => {
        const pattern = new RegExp(
            `^\\d+(\\.\\d{1,${places}})?$`
        );

        return pattern.test(String(value))
            && Number(value) >= minimum
            && Number(value) <= 999999999;
    };

    return Boolean(
        product.sku?.trim()
        && product.sku.length <= 80
        && (product.name_ar?.length ?? 0) <= 200
        && (product.name_en?.length ?? 0) <= 200
        && (product.unit?.length ?? 0) <= 40
        && (product.description?.length ?? 0) <= 3000
        && product.name_ar?.trim()
        && product.unit?.trim()
        && /^\d+$/.test(String(product.currency_id))
        && Number.isSafeInteger(Number(product.currency_id))
        && Number(product.currency_id) > 0
        && decimal(product.unit_price, 6, 0.000001)
        && decimal(product.available_quantity, 3, 0)
        && decimal(product.minimum_order_quantity, 3, 0.001)
        && /^\d+$/.test(String(product.lead_time_days))
        && Number(product.lead_time_days) <= 365
        && ["draft", "active", "archived"].includes(product.status)
    );
}