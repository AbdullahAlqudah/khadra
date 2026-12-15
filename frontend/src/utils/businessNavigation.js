export const sellerRoutes = Object.freeze({
    listings: "/partner/listings",
    fulfillment: "/partner/fulfillment",
    returns: "/partner/returns",
    settlements: "/partner/settlements",
});

export function normalizeNavigationText(value) {
    return String(value ?? "")
        .normalize("NFKC")
        .toLowerCase()
        .replace(/[\u064b-\u065f\u0670]/g, "")
        .replace(/[أإآ]/g, "ا")
        .replace(/ى/g, "ي")
        .replace(/\s+/g, " ")
        .trim();
}

export function matchesNavigationText(text, search) {
    const query = normalizeNavigationText(search);
    const content = normalizeNavigationText(text);

    if (!query) return true;

    return query.split(" ").every(
        word => content.includes(word)
    );
}

export function searchNavigation(items, search) {
    if (!Array.isArray(items)) return [];

    return items.filter(item =>
        matchesNavigationText(
            [
                item.ar,
                item.en,
                item.label,
                item.description,
            ].join(" "),
            search
        )
    );
}