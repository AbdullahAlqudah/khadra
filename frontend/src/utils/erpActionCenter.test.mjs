import { describe, it, expect } from "vitest";
import {
    findingLabel,
    detailTarget,
    formatMilli,
} from "./erpActionCenter.js";

describe("ERP action center", () => {
    it("supports Arabic labels", () => {
        expect(findingLabel("out_of_stock", true))
            .toBe("مخزون نافد");
    });

    it("supports English labels", () => {
        expect(findingLabel("out_of_stock", false))
            .toBe("Out of stock");
    });

    it("handles unknown findings", () => {
        expect(findingLabel("unknown", false))
            .toBe("unknown");
    });

    it("maps stock details", () => {
        expect(detailTarget("out_of_stock")).toEqual({
            endpoint: "stock",
            type: "out_of_stock",
        });
    });

    it("maps expired batches", () => {
        expect(detailTarget("expired_positive_batches"))
            .toEqual({
                endpoint: "batches",
                type: "expired",
            });
    });

    it("maps expiring batches", () => {
        expect(detailTarget("expiring_positive_batches"))
            .toEqual({
                endpoint: "batches",
                type: "expiring",
            });
    });

    it("does not invent unsupported detail endpoints", () => {
        expect(detailTarget("workforce_integrity"))
            .toBeNull();
    });

    it("formats quantities precisely", () => {
        expect(formatMilli("12500")).toBe("12.500");
    });

    it("formats negative exception quantities", () => {
        expect(formatMilli("-1250")).toBe("-1.250");
    });

    it("rejects invalid quantities", () => {
        expect(formatMilli("invalid")).toBe("—");
    });
});