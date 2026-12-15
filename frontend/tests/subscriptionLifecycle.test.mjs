import test from "node:test";
import assert from "node:assert/strict";

import {
  subscriptionLabel,
  canRenewSubscription,
  subscriptionMoney,
} from "../src/utils/subscriptionLifecycle.js";

const id = "01ARZ3NDEKTSV4RRFFQ69G5FAV";

test("expired label", () => {
  assert.equal(subscriptionLabel("expired"), "Expired");
});

test("Arabic label", () => {
  assert.equal(subscriptionLabel("expired", true), "منتهي");
});

test("unknown status", () => {
  assert.equal(subscriptionLabel("invalid"), "Unknown");
});

test("expired subscription renewal", () => {
  assert.equal(
    canRenewSubscription({ status: "expired", public_id: id }),
    true
  );
});

for (const status of ["active", "pending", "cancelled"]) {
  test(`${status} subscription cannot renew`, () => {
    assert.equal(
      canRenewSubscription({ status, public_id: id }),
      false
    );
  });
}

test("invalid identifier", () => {
  assert.equal(
    canRenewSubscription({ status: "expired", public_id: "1" }),
    false
  );
});

test("Jordanian dinar precision", () => {
  assert.equal(subscriptionMoney(12500, "JOD", 3), "12.500 JOD");
});

test("zero amount", () => {
  assert.equal(subscriptionMoney(0, "JOD", 3), "0.000 JOD");
});

test("large exact amount", () => {
  assert.equal(
    subscriptionMoney("9007199254740993", "JOD", 3),
    "9007199254740.993 JOD"
  );
});

test("invalid amount", () => {
  assert.equal(subscriptionMoney(-1, "JOD", 3), "—");
});

test("invalid currency", () => {
  assert.equal(subscriptionMoney(100, "invalid", 3), "—");
});

test("zero decimal currency", () => {
  assert.equal(subscriptionMoney(100, "JPY", 0), "100 JPY");
});