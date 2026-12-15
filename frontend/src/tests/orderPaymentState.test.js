import { describe, expect, it } from "vitest";
import {
    paymentStateLabel,
    sandboxPaymentAllowed,
} from "../utils/orderPaymentState";

describe("order payment safety", () => {
    const sandbox = {
        state: "sandbox_available",
        sandbox_available: true,
        requires_review: false,
        live_payment_available: false,
    };

    it("allows an explicitly available sandbox", () => {
        expect(sandboxPaymentAllowed(sandbox)).toBe(true);
    });

    it("allows sandbox retry", () => {
        expect(sandboxPaymentAllowed({
            ...sandbox,
            state: "sandbox_pending",
        })).toBe(true);
    });

    it("rejects missing payment information", () => {
        expect(sandboxPaymentAllowed(null)).toBe(false);
    });

    it("rejects conflicts", () => {
        expect(sandboxPaymentAllowed({
            ...sandbox,
            state: "payment_conflict",
        })).toBe(false);
    });

    it("rejects review-required payments", () => {
        expect(sandboxPaymentAllowed({
            ...sandbox,
            requires_review: true,
        })).toBe(false);
    });

    it("rejects expired reservations", () => {
        expect(sandboxPaymentAllowed({
            ...sandbox,
            state: "reservation_expired",
        })).toBe(false);
    });

    it("rejects ambiguous live payment configuration", () => {
        expect(sandboxPaymentAllowed({
            ...sandbox,
            live_payment_available: true,
        })).toBe(false);
    });

    it("labels sandbox payments without claiming real revenue", () => {
        expect(paymentStateLabel("sandbox_paid"))
            .toContain("without collecting real money");
    });

    it("supports Arabic", () => {
        expect(paymentStateLabel("sandbox_available", true))
            .toBe("الدفع التجريبي متاح");
    });

    it("handles unknown payment states", () => {
        expect(paymentStateLabel("unknown"))
            .toBe("Payment is currently unavailable");
    });
});