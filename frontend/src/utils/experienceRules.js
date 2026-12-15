import { hasControlCharacters } from "./controlCharacters.js";

export function isArabic(language) {
    return typeof language === "string"
        && /^ar(?:-|$)/i.test(language);
}

export function safeInternalPath(path) {
    return typeof path === "string"
        && path.startsWith("/")
        && !path.startsWith("//")
        && !path.includes("\\")
        && !hasControlCharacters(path);
}

export function matchesSearch(record, search) {
    const normalize = value => String(value ?? "")
        .normalize("NFKC")
        .toLowerCase()
        .replace(/[\u064b-\u065f\u0670]/g, "")
        .replace(/[أإآ]/g, "ا")
        .trim();

    const term = normalize(search);

    if (!term) {
        return true;
    }

    const haystack = normalize([
        record.en,
        record.ar,
        record.descriptionEn,
        record.descriptionAr,
    ].join(" "));

    return term.split(/\s+/).every(word =>
        haystack.includes(word)
    );
}

export function visibleJourneys(records, category, search) {
    return records.filter(record =>
        safeInternalPath(record.path)
        && (category === "all" || record.category === category)
        && matchesSearch(record, search)
    );
}

export function errorCategory(error) {
    const status = error?.response?.status;

    if (!status) return "connection";
    if (status === 401) return "authentication";
    if (status === 403) return "permission";
    if (status === 404) return "not_found";
    if (status === 419) return "session";
    if (status === 422) return "validation";
    if (status === 429) return "rate_limit";
    if (status >= 500) return "server";

    return "unknown";
}