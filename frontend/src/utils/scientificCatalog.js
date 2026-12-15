import { normalizeSpeciesSlug } from "./agriculturalJourney.js";

export function normalizeVarietyId(value) {
    if (typeof value !== "string") return null;

    const id = value.trim().toUpperCase();

    return /^[0-7][0-9A-HJKMNP-TV-Z]{25}$/.test(id)
        ? id
        : null;
}

export function scientificCatalogFilters(params) {
    const rawSpecies = params.get("species");
    const rawVariety = params.get("variety");

    const species = normalizeSpeciesSlug(rawSpecies);
    const variety = normalizeVarietyId(rawVariety);

    return {
        species,
        variety,
        active: Boolean(species || variety),
        invalid: Boolean(
            (rawSpecies !== null && !species) ||
            (rawVariety !== null && !variety)
        ),
    };
}

export function preserveScientificFilters(next, previous) {
    for (const key of ["species", "variety"]) {
        if (previous.has(key) && !next.has(key)) {
            next.set(key, previous.get(key));
        }
    }

    return next;
}

export function clearScientificFilters(params) {
    const next = new URLSearchParams(params);

    next.delete("species");
    next.delete("variety");
    next.delete("page");

    return next;
}

export function scientificCatalogUrl(species, variety = null) {
    const slug = normalizeSpeciesSlug(species);
    const varietyId = normalizeVarietyId(variety);

    if (!slug) return "/catalog";

    const params = new URLSearchParams({
        species: slug,
    });

    if (varietyId) {
        params.set("variety", varietyId);
    }

    return `/catalog?${params.toString()}`;
}