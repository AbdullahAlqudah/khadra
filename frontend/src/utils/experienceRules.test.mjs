import { describe, it, expect } from "vitest";

import {
    isArabic,
    safeInternalPath,
    matchesSearch,
    visibleJourneys,
    errorCategory,
} from "./experienceRules.js";

import {
    customerJourneys,
} from "../config/customerJourneys.js";

describe("KHADRA experience rules", () => {
    it("detects Arabic locales", () => {
        expect(isArabic("ar")).toBe(true);
        expect(isArabic("ar-JO")).toBe(true);
        expect(isArabic("en")).toBe(false);
        expect(isArabic(null)).toBe(false);
    });

    it("allows internal routes", () => {
        expect(safeInternalPath("/catalog")).toBe(true);
    });

    it("rejects external destinations", () => {
        expect(safeInternalPath("//example.com")).toBe(false);
        expect(safeInternalPath("https://example.com")).toBe(false);
        expect(safeInternalPath("javascript:alert(1)")).toBe(false);
    });

    it("rejects ambiguous slash paths", () => {
        expect(safeInternalPath("/\\example.com")).toBe(false);
    });

    it("matches English search", () => {
        expect(matchesSearch({
            en: "Agricultural Marketplace",
        }, "marketplace")).toBe(true);
    });

    it("matches Arabic search", () => {
        expect(matchesSearch({
            ar: "المعدات الزراعية",
        }, "المعدات")).toBe(true);
    });

    it("normalizes Arabic alef", () => {
        expect(matchesSearch({
            ar: "أدوات الزراعة",
        }, "ادوات")).toBe(true);
    });

    it("filters categories", () => {
        const rows = visibleJourneys(
            customerJourneys,
            "growing",
            ""
        );

        expect(rows.length).toBeGreaterThan(0);
        expect(rows.every(
            row => row.category === "growing"
        )).toBe(true);
    });

    it("returns no matches", () => {
        expect(visibleJourneys(
            customerJourneys,
            "all",
            "nonexistent-service-123"
        )).toEqual([]);
    });

    it("uses unique journey IDs", () => {
        const ids = customerJourneys.map(row => row.id);

        expect(new Set(ids).size).toBe(ids.length);
    });

    it("uses internal routes for every journey", () => {
        expect(customerJourneys.every(
            row => safeInternalPath(row.path)
        )).toBe(true);
    });

    it("classifies authentication errors", () => {
        expect(errorCategory({
            response: { status: 401 },
        })).toBe("authentication");
    });

    it("classifies permission errors", () => {
        expect(errorCategory({
            response: { status: 403 },
        })).toBe("permission");
    });

    it("classifies session expiration", () => {
        expect(errorCategory({
            response: { status: 419 },
        })).toBe("session");
    });

    it("classifies validation errors", () => {
        expect(errorCategory({
            response: { status: 422 },
        })).toBe("validation");
    });

    it("classifies rate limiting", () => {
        expect(errorCategory({
            response: { status: 429 },
        })).toBe("rate_limit");
    });

    it("classifies server errors", () => {
        expect(errorCategory({
            response: { status: 503 },
        })).toBe("server");
    });

    it("classifies connection failures", () => {
        expect(errorCategory({})).toBe("connection");
    });
});