import test from "node:test";
import assert from "node:assert/strict";

import {
    normalizeCurrency,
    validateListing,
    listingStatus,
    filterSellerListings,
    MAX_LISTING_PRICE_MINOR,
} from "../src/utils/sellerListingRules.js";

const valid = {
    currency: "JOD",
    unit_price_minor: 2750,
    is_active: true,
};

test("normalizes valid currency codes", () => {
    assert.equal(normalizeCurrency("jod"), "JOD");
    assert.equal(normalizeCurrency(" USD "), "USD");
});

test("rejects invalid currency codes", () => {
    for (const value of [null, 123, "", "JO", "J0D", "JDOD"]) {
        assert.equal(normalizeCurrency(value), null);
    }
});

test("validates a normal listing", () => {
    assert.equal(validateListing(valid).valid, true);
});

test("normalizes string prices into integer values", () => {
    const result = validateListing({
        ...valid,
        currency: "jod",
        unit_price_minor: "2750",
    });

    assert.deepEqual(result.data, valid);
});

test("rejects invalid prices", () => {
    for (const price of [
        0, -1, 1.5, null, true, "", "1e3",
        MAX_LISTING_PRICE_MINOR + 1,
    ]) {
        assert.equal(
            validateListing({
                ...valid,
                unit_price_minor: price,
            }).valid,
            false
        );
    }
});

test("accepts maximum supported price", () => {
    assert.equal(validateListing({
        ...valid,
        unit_price_minor: MAX_LISTING_PRICE_MINOR,
    }).valid, true);
});

test("requires explicit boolean listing status", () => {
    assert.equal(validateListing({
        ...valid,
        is_active: "false",
    }).valid, false);

    assert.equal(validateListing({
        ...valid,
        is_active: false,
    }).valid, true);
});

test("distinguishes unlisted and inactive inventory", () => {
    assert.equal(listingStatus({}), "unlisted");

    assert.equal(listingStatus({
        public_id: "listing",
        is_active: false,
    }), "inactive");

    assert.equal(listingStatus({
        public_id: "listing",
        is_active: true,
    }), "active");
});

test("supports bilingual search and status filtering", () => {
    const items = [
        {
            public_id: "one",
            is_active: true,
            name_ar: "زيتون",
            name_en: "Olive",
            sku: "OL-01",
        },
        {
            public_id: "two",
            is_active: false,
            name_ar: "ليمون",
            name_en: "Lemon",
            sku: "LM-01",
        },
    ];

    assert.equal(filterSellerListings(items, "زيتون", "all").length, 1);
    assert.equal(filterSellerListings(items, "olive", "active").length, 1);
    assert.equal(filterSellerListings(items, "LM-01", "inactive").length, 1);
    assert.equal(filterSellerListings(items, "olive", "inactive").length, 0);
});