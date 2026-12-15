import { safeInteger } from "./marketplacePricing.js";

export const MAX_LISTING_PRICE_MINOR = 1_000_000_000;

export function normalizeCurrency(value) {
    if (typeof value !== "string") {
        return null;
    }

    const code = value.trim().toUpperCase();

    return /^[A-Z]{3}$/.test(code) ? code : null;
}

export function validateListing(fields) {
    const errors = {};

    const currency = normalizeCurrency(fields?.currency);
    const price = safeInteger(fields?.unit_price_minor);
    const active = fields?.is_active;

    if (currency === null) {
        errors.currency = "invalid_currency";
    }

    if (
        price === null ||
        price < 1 ||
        price > MAX_LISTING_PRICE_MINOR
    ) {
        errors.unit_price_minor = "invalid_price";
    }

    if (typeof active !== "boolean") {
        errors.is_active = "invalid_status";
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors,
        data: {
            currency,
            unit_price_minor: price,
            is_active: active,
        },
    };
}

export function listingStatus(item) {
    if (!item?.public_id) {
        return "unlisted";
    }

    if (item.is_active === true || item.is_active === 1) {
        return "active";
    }

    if (item.is_active === false || item.is_active === 0) {
        return "inactive";
    }

    return "unknown";
}

export function filterSellerListings(items, search, status) {
    if (!Array.isArray(items)) {
        return [];
    }

    const term = String(search ?? "").trim().toLowerCase();

    return items.filter(item => {
        const matchesStatus =
            status === "all" || listingStatus(item) === status;

        const matchesSearch = [
            item.name_ar,
            item.name_en,
            item.sku,
            item.warehouse_code,
        ].some(value =>
            String(value ?? "").toLowerCase().includes(term)
        );

        return matchesStatus && matchesSearch;
    });
}