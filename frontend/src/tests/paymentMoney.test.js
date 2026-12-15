import { describe, expect, it } from "vitest";

import {
    decimalToMinor,
    minorToDecimal,
    refundableMinor,
} from "../utils/paymentMoney";

describe("Exact payment money", () => {
    it("supports JOD precision", () => {
        expect(decimalToMinor("20.125", 3))
            .toBe("20125");
    });

    it("supports USD precision", () => {
        expect(decimalToMinor("20.1", 2))
            .toBe("2010");
    });

    it("supports JPY precision", () => {
        expect(decimalToMinor("500", 0))
            .toBe("500");
    });

    it("preserves small amounts", () => {
        expect(decimalToMinor("0.001", 3))
            .toBe("1");
    });

    it("rejects negative payments", () => {
        expect(decimalToMinor("-20", 3))
            .toBeNull();
    });

    it("rejects zero payments", () => {
        expect(decimalToMinor("0", 3))
            .toBeNull();
    });

    it("rejects excess precision", () => {
        expect(decimalToMinor("1.0001", 3))
            .toBeNull();
    });

    it("rejects scientific notation", () => {
        expect(decimalToMinor("1e3", 3))
            .toBeNull();
    });

    it("formats minor units", () => {
        expect(minorToDecimal("20125", 3))
            .toBe("20.125");
    });

    it("formats zero", () => {
        expect(minorToDecimal("0", 3))
            .toBe("0.000");
    });

    it("calculates refundable balance", () => {
        expect(refundableMinor("20000", "5000"))
            .toBe("15000");
    });

    it("rejects inconsistent refunds", () => {
        expect(refundableMinor("1000", "2000"))
            .toBeNull();
    });
});