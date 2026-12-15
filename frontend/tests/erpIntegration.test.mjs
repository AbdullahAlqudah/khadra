import test from "node:test";
import assert from "node:assert/strict";

import {
    inventoryHealth,
} from "../src/utils/inventoryIntegrity.js";

function report(warnings = {}, violations = []) {
    return {
        healthy: violations.length === 0,
        violations,
        warnings: {
            expired_held_reservations: 0,
            ...warnings,
        },
    };
}

test("expired batches require attention", () => {
    assert.equal(
        inventoryHealth(report({
            expired_stock_batches: 2,
        })),
        "warning"
    );
});

test("expiring batches produce warning", () => {
    assert.equal(
        inventoryHealth(report({
            expiring_stock_batches: 1,
        })),
        "warning"
    );
});

test("missing batch history produces warning", () => {
    assert.equal(
        inventoryHealth(report({
            receipt_lines_without_batch: 3,
        })),
        "warning"
    );
});

test("zero batch warnings remain healthy", () => {
    assert.equal(
        inventoryHealth(report({
            expired_stock_batches: 0,
            expiring_stock_batches: 0,
        })),
        "healthy"
    );
});

test("receipt mismatch takes priority over warnings", () => {
    assert.equal(
        inventoryHealth(report(
            { expired_stock_batches: 1 },
            [{ type: "receipt_stock_movement_mismatch" }]
        )),
        "attention_required"
    );
});