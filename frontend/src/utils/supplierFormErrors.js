export function supplierFormErrors(error) {
    if (error?.response?.status !== 422) {
        return {};
    }

    const errors = error.response.data?.errors;

    if (!errors || typeof errors !== "object") {
        return {};
    }

    const allowed = [
        "sku",
        "product_variant_id",
        "name_ar",
        "name_en",
        "description",
        "unit",
        "currency_id",
        "unit_price",
        "available_quantity",
        "minimum_order_quantity",
        "lead_time_days",
        "status",
    ];

    return Object.fromEntries(
        allowed.flatMap(field => {
            const messages = errors[field];

            if (!Array.isArray(messages)) return [];

            const valid = messages.filter(
                message => typeof message === "string"
            );

            return valid.length
                ? [[field, valid.join(" ")]]
                : [];
        })
    );
}