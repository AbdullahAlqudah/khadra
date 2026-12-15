import test from "node:test";
import assert from "node:assert/strict";

import {
    normalizeVarietyId,
    scientificCatalogFilters,
    preserveScientificFilters,
    clearScientificFilters,
    scientificCatalogUrl,
} from "../src/utils/scientificCatalog.js";

const id = "01M8KKX4R1E4A0Y3YH2TM0BDF3";

test("valid variety identifier", () => {
    assert.equal(normalizeVarietyId(id), id);
});

test("lowercase variety identifier is normalized", () => {
    assert.equal(normalizeVarietyId(id.toLowerCase()), id);
});

test("invalid variety identifiers are rejected", () => {
    for (const value of [null, "", "123", {}, "../admin"]) {
        assert.equal(normalizeVarietyId(value), null);
    }
});

test("ULID overflow is rejected", () => {
    assert.equal(normalizeVarietyId("8" + id.slice(1)), null);
});

test("valid species filter", () => {
    const result = scientificCatalogFilters(
        new URLSearchParams("species=olive-tree")
    );

    assert.equal(result.species, "olive-tree");
    assert.equal(result.active, true);
    assert.equal(result.invalid, false);
});

test("invalid species filter fails closed", () => {
    const result = scientificCatalogFilters(
        new URLSearchParams("species=../admin")
    );

    assert.equal(result.invalid, true);
});

test("empty species filter is invalid", () => {
    const result = scientificCatalogFilters(
        new URLSearchParams("species=")
    );

    assert.equal(result.invalid, true);
});

test("ordinary catalog has no scientific filter", () => {
    const result = scientificCatalogFilters(
        new URLSearchParams("search=olive")
    );

    assert.equal(result.active, false);
    assert.equal(result.invalid, false);
});

test("pagination preserves scientific filters", () => {
    const result = preserveScientificFilters(
        new URLSearchParams("page=2"),
        new URLSearchParams(`species=olive&variety=${id}`)
    );

    assert.equal(result.get("species"), "olive");
    assert.equal(result.get("variety"), id);
    assert.equal(result.get("page"), "2");
});

test("clearing scientific filters preserves category", () => {
    const result = clearScientificFilters(
        new URLSearchParams("species=olive&category=trees&page=4")
    );

    assert.equal(result.has("species"), false);
    assert.equal(result.has("page"), false);
    assert.equal(result.get("category"), "trees");
});

test("scientific catalog URL", () => {
    assert.equal(
        scientificCatalogUrl("olive"),
        "/catalog?species=olive"
    );
});

test("scientific catalog URL with variety", () => {
    assert.equal(
        scientificCatalogUrl("olive", id),
        `/catalog?species=olive&variety=${id}`
    );
});

test("invalid slug cannot create arbitrary navigation", () => {
    assert.equal(
        scientificCatalogUrl("https://example.com"),
        "/catalog"
    );
});