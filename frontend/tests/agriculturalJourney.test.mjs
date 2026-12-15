import test from "node:test";
import assert from "node:assert/strict";

import {
    normalizeSpeciesSlug,
    normalizeSpeciesName,
    speciesDisplayName,
    buildAgriculturalJourney,
} from "../src/utils/agriculturalJourney.js";

test("accepts canonical plant slugs", () => {
    assert.equal(
        normalizeSpeciesSlug("solanum-lycopersicum"),
        "solanum-lycopersicum"
    );
});

test("rejects invalid plant slugs", () => {
    for (const value of [
        null,
        undefined,
        12,
        {},
        "",
        "../admin",
        "https://example.com",
        "plant?admin=true",
        "plant#fragment",
        "a".repeat(151),
    ]) {
        assert.equal(normalizeSpeciesSlug(value), null);
    }
});

test("normalizes species names", () => {
    assert.equal(
        normalizeSpeciesName("  Cherry   Tomato  "),
        "Cherry Tomato"
    );
});

test("limits search input to catalog API constraints", () => {
    assert.equal(
        normalizeSpeciesName("a".repeat(200)).length,
        120
    );
});

test("removes control characters", () => {
    assert.equal(
        normalizeSpeciesName("Plant\nName"),
        "Plant Name"
    );
});

test("uses Arabic names when requested", () => {
    assert.equal(
        speciesDisplayName({
            name_ar: "طماطم",
            name_en: "Tomato",
        }, true),
        "طماطم"
    );
});

test("falls back to another available language", () => {
    assert.equal(
        speciesDisplayName({
            name_ar: "",
            name_en: "Tomato",
        }, true),
        "Tomato"
    );
});

test("falls back to scientific name", () => {
    assert.equal(
        speciesDisplayName({
            scientific_name: "Solanum lycopersicum",
        }),
        "Solanum lycopersicum"
    );
});

test("builds species-specific encyclopedia links", () => {
    const journey = buildAgriculturalJourney({
        slug: "tomato",
        name_en: "Tomato",
    });

    assert.equal(
        journey.encyclopedia,
        "/encyclopedia?plant=tomato"
    );
});

test("encodes catalog search parameters safely", () => {
    const journey = buildAgriculturalJourney({
        name_en: "Tomato & Pepper",
    });

    const url = new URL(
        journey.catalog,
        "https://khadra.example"
    );

    assert.equal(
        url.searchParams.get("search"),
        "Tomato & Pepper"
    );

    assert.equal(
        [...url.searchParams.keys()].length,
        1
    );
});

test("uses generic routes when species is missing", () => {
    const journey = buildAgriculturalJourney(null);

    assert.equal(journey.encyclopedia, "/encyclopedia");
    assert.equal(journey.catalog, "/catalog");
    assert.equal(journey.garden, "/my-garden");
    assert.equal(journey.services, "/agricultural-services");
    assert.equal(journey.hasSpecies, false);
});

test("scientific identity is not a guarantee of growing compatibility", () => {
    const journey = buildAgriculturalJourney({
        slug: "olive",
        name_en: "Olive",
        name_ar: "زيتون",
    });

    assert.equal(journey.commercialMatch, "verified_identity");
});

test("name-only commercial searches remain search-only", () => {
    const journey = buildAgriculturalJourney({
        name_en: "Olive",
        name_ar: "زيتون",
    });

    assert.equal(journey.commercialMatch, "search_only");
});

test("invalid scientific slugs cannot establish verified identity", () => {
    const journey = buildAgriculturalJourney({
        slug: "https://example.com",
        name_en: "Olive",
    });

    assert.equal(journey.commercialMatch, "search_only");
});

test("rejects external navigation through species data", () => {
    const journey = buildAgriculturalJourney({
        slug: "https://example.com",
        name_en: "https://example.com",
    });

    assert.equal(journey.encyclopedia, "/encyclopedia");
    assert.ok(journey.catalog.startsWith("/catalog?"));
});