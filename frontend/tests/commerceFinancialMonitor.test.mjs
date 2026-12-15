import test from "node:test";
import assert from "node:assert/strict";

import {
    financialHealth,
    financialViolationLabel,
} from "../src/utils/commerceFinancialMonitor.js";

test("healthy report has no violations", () => {
    assert.equal(
        financialHealth({
            healthy: true,
            violations: [],
        }),
        "healthy"
    );
});

test("unhealthy report requires review", () => {
    assert.equal(
        financialHealth({
            healthy: false,
            violations: [{ type: "invalid_capture" }],
        }),
        "attention_required"
    );
});

test("missing report is not healthy", () => {
    assert.equal(financialHealth(null), "unknown");
});

test("invalid health flag is not healthy", () => {
    assert.equal(
        financialHealth({
            healthy: "true",
            violations: [],
        }),
        "unknown"
    );
});

test("missing violations are not treated as healthy", () => {
    assert.equal(
        financialHealth({ healthy: true }),
        "unknown"
    );
});

test("contradictory report requires review", () => {
    assert.equal(
        financialHealth({
            healthy: true,
            violations: [{ type: "invalid_capture" }],
        }),
        "attention_required"
    );
});

test("known violations have English labels", () => {
    assert.equal(
        financialViolationLabel("invalid_capture", "en"),
        "Invalid captured payments"
    );
});

test("known violations have Arabic labels", () => {
    assert.equal(
        financialViolationLabel("invalid_capture", "ar"),
        "مدفوعات محصلة غير متطابقة"
    );
});

test("unknown violation has a safe fallback", () => {
    assert.equal(
        financialViolationLabel("unknown", "en"),
        "Unclassified financial violation"
    );
});