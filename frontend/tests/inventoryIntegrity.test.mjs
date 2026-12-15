import test from "node:test";
import assert from "node:assert/strict";

import {
    validBalance,
    availableStock,
    canTransferStock,
    validReceipt,
    inventoryHealth,
} from "../src/utils/inventoryIntegrity.js";

test("zero stock is valid", () => {
    assert.equal(validBalance(0, 0), true);
});

test("negative reserved stock is invalid", () => {
    assert.equal(validBalance(1000, -1), false);
});

test("over-reserved stock is invalid", () => {
    assert.equal(validBalance(1000, 1001), false);
});

test("available stock excludes reservations", () => {
    assert.equal(availableStock(1000, 300), 700);
});

test("invalid balance returns null", () => {
    assert.equal(availableStock(100, 200), null);
});

test("reserved stock cannot be transferred", () => {
    assert.equal(canTransferStock(1000, 500, 501), false);
});

test("available stock can be transferred", () => {
    assert.equal(canTransferStock(1000, 500, 500), true);
});

test("zero transfer is invalid", () => {
    assert.equal(canTransferStock(1000, 0, 0), false);
});

test("partial acceptance is valid", () => {
    assert.equal(validReceipt(1000, 750, 250), true);
});

test("receipt quantities must balance", () => {
    assert.equal(validReceipt(1000, 800, 300), false);
});

test("fractional milli quantities are rejected", () => {
    assert.equal(validBalance(100.5, 0), false);
});

test("numeric strings are rejected", () => {
    assert.equal(validBalance("1000", 0), false);
});

test("missing report is unknown", () => {
    assert.equal(inventoryHealth(null), "unknown");
});

test("expired reservations produce warning", () => {
    assert.equal(inventoryHealth({
        healthy: true,
        violations: [],
        warnings: { expired_held_reservations: 2 },
    }), "warning");
});

test("healthy report has no violations or warnings", () => {
    assert.equal(inventoryHealth({
        healthy: true,
        violations: [],
        warnings: { expired_held_reservations: 0 },
    }), "healthy");
});

test("violations require review", () => {
    assert.equal(inventoryHealth({
        healthy: false,
        violations: [{ type: "stock_movement_mismatch" }],
    }), "attention_required");
});

test("missing warning count is unknown", () => {
    assert.equal(inventoryHealth({
        healthy: true,
        violations: [],
    }), "unknown");
});