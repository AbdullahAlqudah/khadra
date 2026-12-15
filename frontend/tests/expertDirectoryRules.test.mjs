import test from "node:test";
import assert from "node:assert/strict";

import {
    normalizeExpertSearch,
    normalizeSpecialization,
    normalizeConsultationMode,
    normalizeExpertPage,
    buildExpertFilters,
    expertDisplayName,
} from "../src/utils/expertDirectoryRules.js";

test("normalizes expert search", () => {
    assert.equal(
        normalizeExpertSearch("  Plant   Health  "),
        "Plant Health"
    );
});

test("supports Arabic search", () => {
    assert.equal(
        normalizeExpertSearch("  صحة النبات  "),
        "صحة النبات"
    );
});

test("limits search length", () => {
    assert.equal(
        normalizeExpertSearch("a".repeat(200)).length,
        100
    );
});

test("rejects invalid search types", () => {
    for (const value of [null, {}, [], 42, true]) {
        assert.equal(normalizeExpertSearch(value), "");
    }
});

test("accepts valid specialization codes", () => {
    assert.equal(
        normalizeSpecialization("plant_health"),
        "plant_health"
    );
});

test("rejects invalid specialization codes", () => {
    for (const value of ["../admin", "<script>", {}, null]) {
        assert.equal(normalizeSpecialization(value), "");
    }
});

test("accepts supported consultation modes", () => {
    assert.equal(normalizeConsultationMode("online"), "online");
    assert.equal(normalizeConsultationMode("field"), "field");
});

test("rejects unsupported consultation modes", () => {
    assert.equal(normalizeConsultationMode("unknown"), "");
});

test("normalizes positive pages", () => {
    assert.equal(normalizeExpertPage("3"), 3);
    assert.equal(normalizeExpertPage(2), 2);
});

test("rejects invalid pages", () => {
    for (const value of [
        0, -1, 1.5, "1e3", true, null, Infinity, {},
    ]) {
        assert.equal(normalizeExpertPage(value), 1);
    }
});

test("builds normalized filters", () => {
    assert.deepEqual(
        buildExpertFilters({
            search: "  soil ",
            specialization: "soil_science",
            mode: "online",
            page: "2",
        }),
        {
            search: "soil",
            specialization: "soil_science",
            mode: "online",
            page: 2,
        }
    );
});

test("omits empty and unsupported filters", () => {
    assert.deepEqual(
        buildExpertFilters({
            search: "",
            specialization: "../private",
            mode: "unknown",
        }),
        { page: 1 }
    );
});

test("selects localized professional title", () => {
    const expert = {
        professional_title_ar: "مهندس زراعي",
        professional_title_en: "Agricultural Engineer",
    };

    assert.equal(
        expertDisplayName(expert, "ar-JO"),
        "مهندس زراعي"
    );

    assert.equal(
        expertDisplayName(expert, "en"),
        "Agricultural Engineer"
    );
});

test("falls back to available professional title", () => {
    assert.equal(
        expertDisplayName({
            professional_title_en: "Agricultural Engineer",
        }, "ar"),
        "Agricultural Engineer"
    );
});

test("handles missing expert information", () => {
    assert.equal(expertDisplayName(null), "");
    assert.equal(expertDisplayName({}), "");
});