import test from "node:test";
import assert from "node:assert/strict";

import {
  commissionPercentage,
  featureAvailable,
  formatMetric,
} from "../src/utils/monetization.js";

const report = {
  active: true,
  conflict: false,
  features: {
    reports: 5,
    catalog: null,
    disabled: 0,
  },
};

test("commission percentage", () => {
  assert.equal(commissionPercentage(750), 7.5);
});

test("invalid commission", () => {
  assert.equal(commissionPercentage(10001), null);
});

test("zero commission", () => {
  assert.equal(commissionPercentage(0), 0);
});

test("available feature", () => {
  assert.equal(featureAvailable(report, "reports", 4), true);
});

test("exhausted feature", () => {
  assert.equal(featureAvailable(report, "reports", 5), false);
});

test("unlimited feature", () => {
  assert.equal(featureAvailable(report, "catalog", 1000), true);
});

test("unknown feature", () => {
  assert.equal(featureAvailable(report, "unknown"), false);
});

test("disabled feature", () => {
  assert.equal(featureAvailable(report, "disabled"), false);
});

test("inactive subscription", () => {
  assert.equal(
    featureAvailable({ ...report, active: false }, "reports"),
    false
  );
});

test("conflicting subscription", () => {
  assert.equal(
    featureAvailable({ ...report, conflict: true }, "reports"),
    false
  );
});

test("negative usage", () => {
  assert.equal(featureAvailable(report, "reports", -1), false);
});

test("missing metric", () => {
  assert.equal(formatMetric(null), "—");
});

test("real zero metric", () => {
  assert.equal(formatMetric(0), "0");
});