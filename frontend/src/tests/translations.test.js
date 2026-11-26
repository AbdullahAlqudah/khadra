import { describe, it, expect } from "vitest";

import ar from "../i18n/locales/ar/common.json";
import en from "../i18n/locales/en/common.json";

describe("KHADRA Translation System", () => {
    it("contains the same translation keys in Arabic and English", () => {
        expect(Object.keys(ar).sort()).toEqual(
            Object.keys(en).sort()
        );
    });

    it("contains no empty Arabic translations", () => {
        Object.values(ar).forEach((value) => {
            expect(typeof value).toBe("string");
            expect(value.trim().length).toBeGreaterThan(0);
        });
    });

    it("contains no empty English translations", () => {
        Object.values(en).forEach((value) => {
            expect(typeof value).toBe("string");
            expect(value.trim().length).toBeGreaterThan(0);
        });
    });

    it("contains the correct application names", () => {
        expect(ar.appName).toBe("خضراء");
        expect(en.appName).toBe("KHADRA");
    });
});