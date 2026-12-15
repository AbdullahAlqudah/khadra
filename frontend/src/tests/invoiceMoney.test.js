import { describe, expect, it } from "vitest";
import { formatMinor } from "../utils/invoiceMoney.js";

describe("Invoice monetary precision", () => {
    it("formats Jordanian dinars", () => {
        expect(formatMinor("12345", "JOD", 3))
            .toBe("12.345 JOD");
    });

    it("formats negative amounts below one unit", () => {
        expect(formatMinor("-25", "JOD", 3))
            .toBe("-0.025 JOD");
    });

    it("formats negative amounts above one unit", () => {
        expect(formatMinor("-12345", "JOD", 3))
            .toBe("-12.345 JOD");
    });

    it("formats zero", () => {
        expect(formatMinor("0", "JOD", 3))
            .toBe("0.000 JOD");
    });

    it("formats zero decimal currencies", () => {
        expect(formatMinor("1234", "JPY", 0))
            .toBe("1,234 JPY");
    });

    it("formats negative zero decimal currencies", () => {
        expect(formatMinor("-1234", "JPY", 0))
            .toBe("-1,234 JPY");
    });

    it("preserves large integer precision", () => {
        expect(formatMinor("9007199254740993", "USD", 2))
            .toBe("90,071,992,547,409.93 USD");
    });

    it("rejects unsafe numeric amounts", () => {
        expect(formatMinor(Number.MAX_SAFE_INTEGER + 1, "JOD", 3))
            .toBe("Amount exceeds display precision");
    });

    it("rejects fractional numeric minor units", () => {
        expect(formatMinor(1.25, "JOD", 3))
            .toBe("Amount exceeds display precision");
    });

    it("handles malformed amounts", () => {
        expect(formatMinor("invalid", "JOD", 3))
            .toBe("invalid minor units (JOD)");
    });

    it("handles invalid decimal places", () => {
        expect(formatMinor("123", "JOD", 8))
            .toBe("123 minor units (JOD)");
    });

    it("formats ordinary safe integer numbers", () => {
        expect(formatMinor(1000, "JOD", 3))
            .toBe("1.000 JOD");
    });
});