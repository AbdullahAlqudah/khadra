import test from "node:test";
import assert from "node:assert/strict";

import {
  allocationLabel,
  allocationHealth,
  allocationAvailable,
} from "../src/utils/batchAllocation.js";

test("English allocation label", () => {
  assert.equal(allocationLabel("held"), "Reserved");
});

test("Arabic allocation label", () => {
  assert.equal(allocationLabel("held", "ar"), "محجوز");
});

test("unknown allocation label", () => {
  assert.equal(allocationLabel("invalid"), "Unknown");
});

test("healthy report", () => {
  assert.equal(allocationHealth({
    healthy: true,
    violations: [],
    warnings: { expired: 0 },
  }), "healthy");
});

test("warning report", () => {
  assert.equal(allocationHealth({
    healthy: true,
    violations: [],
    warnings: { expired: 2 },
  }), "warning");
});

test("unhealthy report", () => {
  assert.equal(allocationHealth({
    healthy: false,
    violations: [],
    warnings: {},
  }), "attention_required");
});

test("violation overrides healthy flag", () => {
  assert.equal(allocationHealth({
    healthy: true,
    violations: [{ type: "scope", count: 1 }],
    warnings: {},
  }), "attention_required");
});

test("missing report", () => {
  assert.equal(allocationHealth(null), "unknown");
});

test("invalid warning count", () => {
  assert.equal(allocationHealth({
    healthy: true,
    violations: [],
    warnings: { expired: -1 },
  }), "unknown");
});

test("available quantity", () => {
  assert.equal(allocationAvailable(1000, 400), 600);
});

test("fully allocated quantity", () => {
  assert.equal(allocationAvailable(1000, 1000), 0);
});

test("overallocated quantity", () => {
  assert.equal(allocationAvailable(1000, 1001), null);
});

test("negative quantity", () => {
  assert.equal(allocationAvailable(-1000, 0), null);
});

test("fractional quantity", () => {
  assert.equal(allocationAvailable(1000.5, 0), null);
});

test("unsafe quantity", () => {
  assert.equal(
    allocationAvailable(Number.MAX_SAFE_INTEGER, 0),
    null
  );
});