import test from "node:test";
import assert from "node:assert/strict";

import {
    metricCount,
    metricRate,
    formatMetric,
    buildOperationalMetrics,
} from "../src/utils/adminDashboardMetrics.js";

test("accepts valid non-negative counts", () => {
    assert.equal(metricCount(0), 0);
    assert.equal(metricCount("12"), 12);
});

test("rejects missing and invalid counts", () => {
    assert.equal(metricCount(null), null);
    assert.equal(metricCount(undefined), null);
    assert.equal(metricCount(""), null);
    assert.equal(metricCount(-1), null);
    assert.equal(metricCount(1.5), null);
    assert.equal(metricCount("invalid"), null);
});

test("calculates accurate rates", () => {
    assert.equal(metricRate(5, 20), 25);
    assert.equal(metricRate(1, 3), 33.3);
    assert.equal(metricRate(0, 10), 0);
    assert.equal(metricRate(10, 10), 100);
});

test("rejects undefined or inconsistent rates", () => {
    assert.equal(metricRate(0, 0), null);
    assert.equal(metricRate(20, 10), null);
    assert.equal(metricRate(null, 10), null);
    assert.equal(metricRate(1, null), null);
});

test("does not present missing values as zero", () => {
    assert.equal(formatMetric(null), "—");
    assert.equal(formatMetric(0), "0");
});

test("supports incomplete dashboard data", () => {
    assert.deepEqual(buildOperationalMetrics({}), {
        users: null,
        organizations: null,
        partners: null,
        activities: null,
    });
});

test("builds operational metrics independently", () => {
    const result = buildOperationalMetrics({
        users: { active: 8, total: 10 },
        organizations: { verified: 2, total: 10 },
        partners: {
            active: 3,
            total: 10,
            approved_activities: 5,
            activities: 20,
        },
    });

    assert.deepEqual(result, {
        users: 80,
        organizations: 20,
        partners: 30,
        activities: 25,
    });
});
test("rejects coercion of invalid data", () => {
    for (const value of [
        true,
        false,
        [],
        {},
        " ",
        "0x10",
        "1e3",
        NaN,
        Infinity,
        -Infinity,
        Number.MAX_SAFE_INTEGER + 1,
    ]) {
        assert.equal(metricCount(value), null);
    }
});

test("accepts legitimate database count strings", () => {
    assert.equal(metricCount("0"), 0);
    assert.equal(metricCount("120"), 120);
    assert.equal(metricCount(" 15 "), 15);
});

test("rejects inconsistent aggregate statistics", () => {
    const result = buildOperationalMetrics({
        users: { active: 20, total: 10 },
        organizations: { verified: true, total: 10 },
        partners: {
            active: 0,
            total: 0,
            approved_activities: 12,
            activities: 5,
        },
    });

    assert.deepEqual(result, {
        users: null,
        organizations: null,
        partners: null,
        activities: null,
    });
});

test("handles invalid dashboard timestamps", async () => {
    const { formatDashboardTimestamp } =
        await import("../src/utils/adminDashboardMetrics.js");

    assert.equal(formatDashboardTimestamp(null), "—");
    assert.equal(formatDashboardTimestamp(""), "—");
    assert.equal(formatDashboardTimestamp("invalid"), "—");

    assert.notEqual(
        formatDashboardTimestamp("2026-12-06T10:00:00Z"),
        "—"
    );
});