import { describe, expect, it } from "vitest";

import {
    hasControlCharacters,
    replaceControlCharacters,
} from "../utils/controlCharacters.js";

describe("Control character security", () => {
    it("rejects all ASCII control characters", () => {
        for (let code = 0; code <= 31; code += 1) {
            expect(
                hasControlCharacters(String.fromCharCode(code))
            ).toBe(true);
        }
    });

    it("rejects DEL", () => {
        expect(hasControlCharacters(String.fromCharCode(127)))
            .toBe(true);
    });

    it("allows normal spaces by default", () => {
        expect(hasControlCharacters("hello world")).toBe(false);
    });

    it("rejects spaces in strict workspace paths", () => {
        expect(hasControlCharacters("/admin/my page", true))
            .toBe(true);
    });

    it("detects embedded null characters", () => {
        expect(hasControlCharacters("admin" + String.fromCharCode(0)))
            .toBe(true);
    });

    it("preserves Arabic text", () => {
        expect(hasControlCharacters("خضراء الزراعية")).toBe(false);
    });

    it("preserves Unicode characters", () => {
        expect(hasControlCharacters("🌱")).toBe(false);
    });

    it("replaces every ASCII control character", () => {
        for (let code = 0; code <= 31; code += 1) {
            expect(
                replaceControlCharacters(
                    "a" + String.fromCharCode(code) + "b"
                )
            ).toBe("a b");
        }
    });

    it("replaces DEL", () => {
        expect(
            replaceControlCharacters(
                "a" + String.fromCharCode(127) + "b"
            )
        ).toBe("a b");
    });

    it("preserves ordinary multilingual text", () => {
        expect(replaceControlCharacters("خضراء 🌱 Khadra"))
            .toBe("خضراء 🌱 Khadra");
    });

    it("handles empty strings", () => {
        expect(hasControlCharacters("")).toBe(false);
        expect(replaceControlCharacters("")).toBe("");
    });

    it("handles non-string values", () => {
        expect(hasControlCharacters(null)).toBe(false);
        expect(replaceControlCharacters(null)).toBeNull();
    });
});