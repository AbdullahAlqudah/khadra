export const CONSULTATION_MODES = Object.freeze([
    "online",
    "field",
]);

export function normalizeExpertSearch(value) {
    if (typeof value !== "string") return "";

    return value.trim()
        .replace(/\s+/g, " ")
        .slice(0, 100);
}

export function normalizeSpecialization(value) {
    if (typeof value !== "string") return "";

    const code = value.trim();

    return /^[a-zA-Z0-9_-]{1,100}$/.test(code)
        ? code
        : "";
}

export function normalizeConsultationMode(value) {
    return CONSULTATION_MODES.includes(value)
        ? value
        : "";
}

export function normalizeExpertPage(value) {
    if (
        typeof value !== "string" &&
        typeof value !== "number"
    ) {
        return 1;
    }

    if (!/^\d+$/.test(String(value))) return 1;

    const number = Number(value);

    return Number.isSafeInteger(number) && number >= 1
        ? number
        : 1;
}

export function buildExpertFilters(input = {}) {
    const search = normalizeExpertSearch(input.search);

    const specialization = normalizeSpecialization(
        input.specialization
    );

    const mode = normalizeConsultationMode(input.mode);

    return {
        ...(search ? { search } : {}),
        ...(specialization ? { specialization } : {}),
        ...(mode ? { mode } : {}),
        page: normalizeExpertPage(input.page),
    };
}

export function expertDisplayName(expert, language = "en") {
    if (!expert || typeof expert !== "object") return "";

    const ar = String(language).startsWith("ar");

    const primary = ar
        ? expert.professional_title_ar
        : expert.professional_title_en;

    const secondary = ar
        ? expert.professional_title_en
        : expert.professional_title_ar;

    return [primary, secondary, expert.name]
        .find(value =>
            typeof value === "string" &&
            value.trim().length > 0
        )?.trim() ?? "";
}