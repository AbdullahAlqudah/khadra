import test from "node:test";
import assert from "node:assert/strict";

import {
    appointmentStatus,
    appointmentActions,
    formatAppointmentDate,
    appointmentLabel,
} from "../src/utils/appointmentPresentation.js";

const appointment = {
    status: "proposed",
    starts_at: "2027-01-01T12:00:00Z",
};

const before = Date.parse("2027-01-01T11:00:00Z");
const after = Date.parse("2027-01-01T13:00:00Z");

test("future proposal remains proposed", () => {
    assert.equal(
        appointmentStatus(appointment, before),
        "proposed"
    );
});

test("past proposal is expired", () => {
    assert.equal(
        appointmentStatus(appointment, after),
        "expired"
    );
});

test("confirmed appointment does not expire", () => {
    assert.equal(
        appointmentStatus(
            { ...appointment, status: "confirmed" },
            after
        ),
        "confirmed"
    );
});

test("expert can confirm future proposal", () => {
    assert.equal(
        appointmentActions(
            appointment, "accepted", "expert", before
        ).canConfirm,
        true
    );
});

test("customer cannot confirm as expert", () => {
    assert.equal(
        appointmentActions(
            appointment, "accepted", "customer", before
        ).canConfirm,
        false
    );
});

test("expired proposal cannot be confirmed", () => {
    assert.equal(
        appointmentActions(
            appointment, "accepted", "expert", after
        ).canConfirm,
        false
    );
});

test("customer can cancel confirmed appointment", () => {
    assert.equal(
        appointmentActions(
            { ...appointment, status: "confirmed" },
            "scheduled",
            "customer",
            before
        ).canCancel,
        true
    );
});

test("in-progress service cannot be cancelled", () => {
    assert.equal(
        appointmentActions(
            { ...appointment, status: "confirmed" },
            "in_progress",
            "customer",
            before
        ).canCancel,
        false
    );
});

test("unknown role cannot cancel", () => {
    assert.equal(
        appointmentActions(
            appointment, "accepted", "guest", before
        ).canCancel,
        false
    );
});

test("expired appointment is terminal in presentation", () => {
    assert.equal(
        appointmentActions(
            appointment, "accepted", "expert", after
        ).isTerminal,
        true
    );
});

test("invalid date returns placeholder", () => {
    assert.equal(formatAppointmentDate("invalid"), "—");
});

test("date formatter supports Arabic", () => {
    assert.notEqual(
        formatAppointmentDate(appointment.starts_at, "ar-JO"),
        "—"
    );
});

test("Arabic appointment labels are supported", () => {
    assert.equal(
        appointmentLabel("confirmed", "ar"),
        "مؤكد"
    );
});

test("English appointment labels are supported", () => {
    assert.equal(
        appointmentLabel("confirmed", "en"),
        "Confirmed"
    );
});

test("unknown appointment label is safe", () => {
    assert.equal(appointmentLabel("invalid"), "—");
});