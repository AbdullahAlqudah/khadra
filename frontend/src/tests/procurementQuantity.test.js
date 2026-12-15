import { describe, expect, it } from "vitest";

import {
    milliQuantity,
    outstandingQuantity,
} from "../utils/procurementQuantity";

describe("Procurement quantities", () => {
    it("formats milli quantities", () => {
        expect(milliQuantity(1250)).toBe("1.250");
    });

    it("formats zero", () => {
        expect(milliQuantity(0)).toBe("0.000");
    });

    it("calculates outstanding quantities", () => {
        expect(outstandingQuantity(5000, 1250)).toBe("3.750");
    });

    it("handles fully received quantities", () => {
        expect(outstandingQuantity(5000, 5000)).toBe("0.000");
    });

    it("rejects negative quantities", () => {
        expect(milliQuantity(-1)).toBe("-");
    });

    it("rejects inconsistent receipt quantities", () => {
        expect(outstandingQuantity(1000, 2000)).toBe("-");
    });

    it("preserves large integer precision", () => {
        expect(
            milliQuantity("9007199254740993")
        ).toBe("9007199254740.993");
    });
});