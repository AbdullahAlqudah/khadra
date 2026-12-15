import test from "node:test";
import assert from "node:assert/strict";

import {
    paymentStatusLabel,
    reviewActions,
    validPaymentId,
    displayMinorAmount,
} from "../src/utils/paymentManagement.js";

test("Arabic status translation", () => {
    assert.equal(
        paymentStatusLabel("submitted", "ar"),
        "تم التقديم"
    );
});

test("English status translation", () => {
    assert.equal(
        paymentStatusLabel("reconciled"),
        "Reconciled"
    );
});

test("submitted transfer actions", () => {
    assert.deepEqual(
        reviewActions("submitted"),
        ["under_review", "rejected"]
    );
});

test("reviewed transfer actions", () => {
    assert.deepEqual(
        reviewActions("under_review"),
        ["statement_matched", "rejected"]
    );
});

test("matched transfer cannot be captured from UI", () => {
    assert.deepEqual(reviewActions("statement_matched"), []);
});

test("rejected transfer cannot be reopened", () => {
    assert.deepEqual(reviewActions("rejected"), []);
});

test("reconciled transfer is terminal", () => {
    assert.deepEqual(reviewActions("reconciled"), []);
});

test("valid public identifier", () => {
    assert.equal(
        validPaymentId("01ARZ3NDEKTSV4RRFFQ69G5FAV"),
        true
    );
});

test("invalid public identifier", () => {
    assert.equal(validPaymentId("../admin"), false);
});

test("amount retains exact minor units", () => {
    assert.equal(
        displayMinorAmount("12500", "JOD"),
        "12500 JOD (minor units)"
    );
});

test("invalid amount is hidden", () => {
    assert.equal(displayMinorAmount("-100", "JOD"), "—");
});

test("invalid currency is hidden", () => {
    assert.equal(displayMinorAmount("100", "INVALID"), "—");
});