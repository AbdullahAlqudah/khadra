import { describe, expect, it } from "vitest";
import { paymentExperience } from "../utils/paymentExperience";

describe("Payment experience", () => {
    it("does not treat pending as confirmed", () => {
        expect(paymentExperience("pending").confirmed)
            .toBe(false);
    });

    it("does not trust unknown statuses", () => {
        expect(paymentExperience("success").confirmed)
            .toBe(false);
    });

    it("supports captured status", () => {
        expect(paymentExperience("captured").confirmed)
            .toBe(true);
    });

    it("does not treat refunds as confirmed payments", () => {
        expect(paymentExperience("refunded").confirmed)
            .toBe(false);
    });

    it("supports Arabic", () => {
        expect(paymentExperience("pending", true).label)
            .toBe("بانتظار تأكيد الدفع");
    });
});