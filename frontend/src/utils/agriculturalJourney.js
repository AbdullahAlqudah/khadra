import { replaceControlCharacters } from "./controlCharacters.js";

export function normalizeSpeciesSlug(value) {
    if (typeof value !== "string") return null;

    const slug = value.trim();

    if (
        slug.length === 0 ||
        slug.length > 150 ||
        !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)
    ) {
        return null;
    }

    return slug;
}

export function normalizeSpeciesName(value) {
    if (typeof value !== "string") return "";

    return Array.from(
        replaceControlCharacters(value)
            .replace(/\s+/g, " ")
            .trim()
    ).slice(0, 120).join("");
}

export function speciesDisplayName(species, arabic = false) {
    if (!species || typeof species !== "object") return "";

    const names = arabic
        ? [species.name_ar, species.name_en, species.scientific_name]
        : [species.name_en, species.name_ar, species.scientific_name];

    for (const name of names) {
        const normalized = normalizeSpeciesName(name);

        if (normalized) return normalized;
    }

    return "";
}

export function buildAgriculturalJourney(species, arabic = false) {
    const slug = normalizeSpeciesSlug(species?.slug);
    const name = speciesDisplayName(species, arabic);

    const catalogParams = new URLSearchParams();

    if (slug) {
        catalogParams.set("species", slug);
    } else if (name) {
        catalogParams.set("search", name);
    }

    return {
        encyclopedia: slug
            ? `/encyclopedia?plant=${encodeURIComponent(slug)}`
            : "/encyclopedia",

        advisor: "/growing-advisor",

        catalog: slug || name
            ? `/catalog?${catalogParams.toString()}`
            : "/catalog",

        services: "/agricultural-services",

        garden: "/my-garden",

        speciesName: name,

        hasSpecies: Boolean(slug),

        commercialMatch: slug ? "verified_identity" : "search_only",
    };
}