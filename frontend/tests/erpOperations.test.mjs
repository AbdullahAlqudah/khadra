import test from "node:test";
import assert from "node:assert/strict";

import {
  formatOperationalCount,
  formatOperationalRate,
  operationalHealth,
} from "../src/utils/erpOperations.js";

test("formats a valid count", () => {
  assert.equal(formatOperationalCount(1200), "1,200");
});

test("preserves real zero", () => {
  assert.equal(formatOperationalCount(0), "0");
});

test("rejects missing count", () => {
  assert.equal(formatOperationalCount(null), "—");
});

test("rejects negative count", () => {
  assert.equal(formatOperationalCount(-1), "—");
});

test("rejects fractional count", () => {
  assert.equal(formatOperationalCount(1.5), "—");
});

test("formats a valid rate", () => {
  assert.equal(formatOperationalRate(75.25), "75.25%");
});

test("preserves zero rate", () => {
  assert.equal(formatOperationalRate(0), "0%");
});

test("rejects missing rate", () => {
  assert.equal(formatOperationalRate(null), "—");
});

test("rejects invalid rate", () => {
  assert.equal(formatOperationalRate(101), "—");
});

test("healthy report", () => {
  assert.equal(
    operationalHealth({ healthy: true }),
    "healthy"
  );
});

test("unhealthy report", () => {
  assert.equal(
    operationalHealth({ healthy: false }),
    "attention_required"
  );
});

test("missing report", () => {
  assert.equal(operationalHealth(null), "unknown");
});