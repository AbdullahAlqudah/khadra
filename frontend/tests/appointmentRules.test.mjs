import test from "node:test";
import assert from "node:assert/strict";

import {
    validateAppointment,
    appointmentsOverlap,
    normalizeConsultationMode,
    normalizeExpertPublicId,
} from "../src/utils/appointmentRules.js";

const now = Date.parse("2027-01-01T08:00:00Z");

const valid = {
    expert_public_id: "01ARZ3NDEKTSV4RRFFQ69G5FAV",
    consultation_mode: "online",
    starts_at: "2027-01-01T09:00:00Z",
    ends_at: "2027-01-01T10:00:00Z",
};

test("valid appointment", () => {
    assert.equal(validateAppointment(valid, now).valid, true);
});

test("invalid expert is rejected", () => {
    assert.equal(
        validateAppointment({ ...valid, expert_public_id: "123" }, now).valid,
        false
    );
});

test("unsupported mode is rejected", () => {
    assert.equal(normalizeConsultationMode("unknown"), null);
});

test("field mode is supported", () => {
    assert.equal(normalizeConsultationMode("field"), "field");
});

test("valid public id is preserved", () => {
    assert.equal(
        normalizeExpertPublicId(valid.expert_public_id),
        valid.expert_public_id
    );
});

test("past appointment is rejected", () => {
    assert.equal(
        validateAppointment(valid, Date.parse(valid.starts_at)).valid,
        false
    );
});

test("short duration is rejected", () => {
    assert.equal(validateAppointment({
        ...valid,
        ends_at: "2027-01-01T09:05:00Z",
    }, now).valid, false);
});

test("excessive duration is rejected", () => {
    assert.equal(validateAppointment({
        ...valid,
        ends_at: "2027-01-01T18:00:00Z",
    }, now).valid, false);
});

test("timezone-less date is rejected", () => {
    assert.equal(validateAppointment({
        ...valid,
        starts_at: "2027-01-01T09:00:00",
    }, now).valid, false);
});

test("impossible calendar date is rejected", () => {
    assert.equal(validateAppointment({
        ...valid,
        starts_at: "2027-02-30T09:00:00Z",
    }, now).valid, false);
});

test("overlapping appointments are detected", () => {
    assert.equal(appointmentsOverlap(valid, {
        starts_at: "2027-01-01T09:30:00Z",
        ends_at: "2027-01-01T10:30:00Z",
    }), true);
});

test("adjacent appointments are allowed", () => {
    assert.equal(appointmentsOverlap(valid, {
        starts_at: "2027-01-01T10:00:00Z",
        ends_at: "2027-01-01T11:00:00Z",
    }), false);
});

test("invalid overlap input is unknown", () => {
    assert.equal(appointmentsOverlap(valid, {}), null);
});

test("payload uses UTC timestamps", () => {
    const result = validateAppointment({
        ...valid,
        starts_at: "2027-01-01T12:00:00+03:00",
        ends_at: "2027-01-01T13:00:00+03:00",
    }, now);

    assert.equal(
        result.payload.starts_at,
        "2027-01-01T09:00:00.000Z"
    );
});