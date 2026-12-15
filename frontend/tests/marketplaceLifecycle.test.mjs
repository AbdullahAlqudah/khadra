import test from "node:test";
import assert from "node:assert/strict";

import {
    shipmentStatus,
    validateDispatch,
    validateReturnDecision,
    reconcileSettlement,
} from "../src/utils/marketplaceLifecycle.js";

test("shipment starts awaiting dispatch", () => {
    assert.equal(shipmentStatus(null), "awaiting_dispatch");
    assert.equal(shipmentStatus({}), "awaiting_dispatch");
});

test("dispatched shipment is identified", () => {
    assert.equal(
        shipmentStatus({ dispatched_at: "2026-12-01" }),
        "dispatched"
    );
});

test("delivered shipment takes precedence", () => {
    assert.equal(shipmentStatus({
        dispatched_at: "2026-12-01",
        delivered_at: "2026-12-02",
    }), "delivered");
});

test("dispatch fields are normalized", () => {
    assert.deepEqual(validateDispatch({
        carrier: " Carrier ",
        tracking_code: " ABC-123 ",
    }), {
        valid: true,
        data: {
            carrier: "Carrier",
            tracking_code: "ABC-123",
        },
    });
});

test("invalid dispatch data is rejected", () => {
    assert.equal(validateDispatch(null).valid, false);

    assert.equal(validateDispatch({
        carrier: " ",
        tracking_code: "ABC",
    }).valid, false);

    assert.equal(validateDispatch({
        carrier: "Carrier",
        tracking_code: "A".repeat(101),
    }).valid, false);
});

test("return rejection cannot restock inventory", () => {
    const result = validateReturnDecision({
        decision: "reject",
        decision_note: "Not eligible",
        restock: true,
    }, false);

    assert.equal(result.valid, true);
    assert.equal(result.data.restock, false);
});

test("sandbox refund requires availability", () => {
    const fields = {
        decision: "refund",
        decision_note: "Returned product",
        restock: true,
    };

    assert.equal(validateReturnDecision(fields, false).valid, false);
    assert.equal(validateReturnDecision(fields, true).valid, true);
});

test("invalid return decisions are rejected", () => {
    assert.equal(validateReturnDecision({
        decision: "unknown",
        decision_note: "Test",
    }, true).valid, false);

    assert.equal(validateReturnDecision({
        decision: "reject",
        decision_note: " ",
    }, true).valid, false);
});

test("return notes respect length boundaries", () => {
    assert.equal(validateReturnDecision({
        decision: "reject",
        decision_note: "A".repeat(1000),
    }, false).valid, true);

    assert.equal(validateReturnDecision({
        decision: "reject",
        decision_note: "A".repeat(1001),
    }, false).valid, false);
});

const settlement = {
    gross_minor: 100000,
    refund_minor: 20000,
    commission_minor: 4000,
    net_minor: 76000,
};

test("valid settlement balances", () => {
    assert.equal(reconcileSettlement(settlement), true);
});

test("incorrect net amount is detected", () => {
    assert.equal(reconcileSettlement({
        ...settlement,
        net_minor: 76001,
    }), false);
});

test("missing financial data is rejected", () => {
    assert.equal(reconcileSettlement(null), false);

    assert.equal(reconcileSettlement({
        ...settlement,
        refund_minor: null,
    }), false);
});

test("excessive refunds are rejected", () => {
    assert.equal(reconcileSettlement({
        ...settlement,
        refund_minor: 100001,
    }), false);
});

test("full refund reconciles with zero net", () => {
    assert.equal(reconcileSettlement({
        gross_minor: 1000,
        refund_minor: 1000,
        commission_minor: 0,
        net_minor: 0,
    }), true);
});

test("founding partner zero commission reconciles", () => {
    assert.equal(reconcileSettlement({
        gross_minor: 1000,
        refund_minor: 200,
        commission_minor: 0,
        net_minor: 800,
    }), true);
});