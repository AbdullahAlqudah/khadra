import test from "node:test";
import assert from "node:assert/strict";

import {
    safeInteger,
    validQuantity,
    lineSubtotal,
    summarizeCart,
    canReserveCart,
} from "../src/utils/marketplacePricing.js";

const line = (overrides = {}) => ({
    listing_public_id: "listing-1",
    currency: "JOD",
    decimal_places: 3,
    unit_price_minor: 2750,
    quantity: 2,
    ...overrides,
});

test("calculates money in integer minor units", () => {
    assert.equal(lineSubtotal(2750, 3), 8250);
    assert.equal(lineSubtotal("2750", "3"), 8250);
});

test("rejects unsafe financial inputs", () => {
    for (const value of [
        null,
        undefined,
        true,
        false,
        [],
        {},
        NaN,
        Infinity,
        -1,
        1.5,
        "",
        " ",
        "1e3",
    ]) {
        assert.equal(safeInteger(value), null);
    }
});

test("validates supported quantity boundaries", () => {
    assert.equal(validQuantity(1), true);
    assert.equal(validQuantity(999), true);
    assert.equal(validQuantity(0), false);
    assert.equal(validQuantity(1000), false);
    assert.equal(validQuantity(1.5), false);
});

test("rejects zero and negative listing prices", () => {
    assert.equal(lineSubtotal(0, 2), null);
    assert.equal(lineSubtotal(-1, 2), null);
});

test("prevents integer overflow", () => {
    assert.equal(
        lineSubtotal(Number.MAX_SAFE_INTEGER, 2),
        null
    );
});

test("summarizes multiple listings accurately", () => {
    const result = summarizeCart([
        line(),
        line({
            listing_public_id: "listing-2",
            unit_price_minor: 1250,
            quantity: 4,
        }),
    ]);

    assert.deepEqual(result, {
        valid: true,
        reason: null,
        lineCount: 2,
        itemCount: 6,
        subtotalMinor: 10500,
        currency: "JOD",
        decimalPlaces: 3,
    });
});

test("rejects mixed currency totals", () => {
    const result = summarizeCart([
        line(),
        line({
            listing_public_id: "listing-2",
            currency: "USD",
            decimal_places: 2,
        }),
    ]);

    assert.equal(result.valid, false);
    assert.equal(result.reason, "mixed_currency");
    assert.equal(result.subtotalMinor, null);
});

test("rejects inconsistent currency precision", () => {
    const result = summarizeCart([
        line(),
        line({
            listing_public_id: "listing-2",
            decimal_places: 2,
        }),
    ]);

    assert.equal(result.valid, false);
});

test("rejects duplicate listings", () => {
    assert.equal(
        summarizeCart([line(), line()]).reason,
        "invalid_listing"
    );
});

test("rejects missing or malformed listing data", () => {
    assert.equal(summarizeCart(null).valid, false);
    assert.equal(summarizeCart([null]).valid, false);
    assert.equal(summarizeCart([{}]).valid, false);
});

test("empty carts cannot be reserved", () => {
    assert.equal(summarizeCart([]).subtotalMinor, 0);
    assert.equal(canReserveCart([]), false);
});

test("valid carts can be reserved", () => {
    assert.equal(canReserveCart([line()]), true);
});

test("invalid carts cannot be reserved", () => {
    assert.equal(
        canReserveCart([line({ quantity: 0 })]),
        false
    );

    assert.equal(
        canReserveCart([line({ unit_price_minor: null })]),
        false
    );
});