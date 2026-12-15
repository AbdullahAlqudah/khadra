import test from "node:test";
import assert from "node:assert/strict";

import {
    consentState,
    consentLabel,
} from "../src/utils/appointmentConsent.js";

const futureDate = () =>
    new Date(Date.now() + 86400000).toISOString();

const proposal = (responses = {}) => ({
    status: "proposed",
    starts_at: futureDate(),
    responses,
});

test("customer can respond to new proposal", () => {
    assert.equal(
        consentState(proposal(), "customer").canRespond,
        true
    );
});

test("expert can respond to new proposal", () => {
    assert.equal(
        consentState(proposal(), "expert").canRespond,
        true
    );
});

test("customer cannot submit second response", () => {
    assert.equal(
        consentState(
            proposal({ customer: "confirmed" }),
            "customer"
        ).canRespond,
        false
    );
});

test("expert can respond after customer approval", () => {
    assert.equal(
        consentState(
            proposal({ customer: "confirmed" }),
            "expert"
        ).canRespond,
        true
    );
});

test("admin cannot impersonate participants", () => {
    assert.equal(
        consentState(proposal(), "admin").canRespond,
        false
    );
});

test("confirmed appointment cannot receive new response", () => {
    assert.equal(
        consentState({
            ...proposal(),
            status: "confirmed",
        }, "customer").canRespond,
        false
    );
});

test("expired proposal cannot receive response", () => {
    assert.equal(
        consentState({
            ...proposal(),
            starts_at: "2000-01-01T12:00:00Z",
        }, "customer").canRespond,
        false
    );
});

test("invalid appointment date blocks response", () => {
    assert.equal(
        consentState({
            status: "proposed",
            starts_at: "invalid",
        }, "customer").canRespond,
        false
    );
});

test("missing appointment date blocks response", () => {
    assert.equal(
        consentState({
            status: "proposed",
        }, "expert").canRespond,
        false
    );
});

test("Arabic label is supported", () => {
    assert.equal(
        consentLabel("confirmed", "ar"),
        "تمت الموافقة"
    );
});

test("English label is supported", () => {
    assert.equal(
        consentLabel("declined", "en"),
        "Declined"
    );
});

test("pending response has readable label", () => {
    assert.equal(
        consentLabel(null, "en"),
        "Awaiting response"
    );
});