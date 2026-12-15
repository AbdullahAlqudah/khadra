import test from "node:test";
import assert from "node:assert/strict";

import {
    sectionAvailable,
    dashboardCount,
    metricRate,
} from "../src/utils/adminDashboardMetrics.js";

test("available sections are explicitly authorized", () => {
    const data = {
        section_availability: {
            users: "available",
            partners: "restricted",
            workforce: "unavailable",
        },
    };

    assert.equal(sectionAvailable(data, "users"), true);
    assert.equal(sectionAvailable(data, "partners"), false);
    assert.equal(sectionAvailable(data, "workforce"), false);
    assert.equal(sectionAvailable(data, "unknown"), false);
});

test("missing authorization metadata fails closed", () => {
    assert.equal(sectionAvailable({}, "users"), false);
    assert.equal(sectionAvailable(null, "users"), false);
});

test("restricted statistics are not converted into zero", () => {
    assert.equal(dashboardCount(null), "—");
    assert.equal(dashboardCount(undefined), "—");
    assert.equal(dashboardCount(0), 0);
});

test("missing or restricted counts cannot generate percentages", () => {
    assert.equal(metricRate(null, 100), null);
    assert.equal(metricRate(5, null), null);
    assert.equal(metricRate(0, 100), 0);
});