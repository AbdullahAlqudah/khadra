import test from "node:test";
import assert from "node:assert/strict";

import {
    appointmentNotificationLabel,
    isUnreadNotification,
} from "../src/utils/appointmentNotifications.js";

test("customer acceptance English", () => {
    assert.equal(
        appointmentNotificationLabel(
            "customer_accepted",
            "en"
        ),
        "The customer accepted the appointment."
    );
});

test("customer acceptance Arabic", () => {
    assert.equal(
        appointmentNotificationLabel(
            "customer_accepted",
            "ar"
        ),
        "وافق العميل على الموعد."
    );
});

test("expert acceptance Arabic", () => {
    assert.equal(
        appointmentNotificationLabel(
            "expert_accepted",
            "ar-JO"
        ),
        "وافق الخبير على الموعد."
    );
});

test("confirmed appointment label", () => {
    assert.equal(
        appointmentNotificationLabel(
            "appointment_confirmed"
        ),
        "Your appointment is confirmed."
    );
});

test("unknown event has safe fallback", () => {
    assert.equal(
        appointmentNotificationLabel("unknown"),
        "Appointment update."
    );
});

test("unknown event has Arabic fallback", () => {
    assert.equal(
        appointmentNotificationLabel("unknown", "ar"),
        "تحديث على الموعد."
    );
});

test("null read date is unread", () => {
    assert.equal(
        isUnreadNotification({ read_at: null }),
        true
    );
});

test("read date marks notification as read", () => {
    assert.equal(
        isUnreadNotification({
            read_at: "2026-12-06 12:00:00",
        }),
        false
    );
});

test("missing notification is not unread", () => {
    assert.equal(
        isUnreadNotification(null),
        false
    );
});