import { describe, expect, it } from "vitest";
import { commercialCapabilities } from "../utils/commercialCapabilities";

function workspace(code, operational = true) {
    return {
        type: "partner",
        operational: true,
        activities: [{ code, operational }],
    };
}

describe("Commercial capabilities", () => {
    it("does not expose partner features to customers", () => {
        expect(commercialCapabilities({
            type: "customer",
        }, true)).toEqual([]);
    });

    it("exposes marketplace functions to eligible sellers", () => {
        const result = commercialCapabilities(
            workspace("marketplace_seller"), true
        );

        expect(result).toHaveLength(4);
        expect(result.every(item => item.enabled)).toBe(true);
    });

    it("does not grant marketplace access to suppliers", () => {
        const result = commercialCapabilities(
            workspace("supplier"), true
        );

        expect(result).toHaveLength(3);
        expect(result.some(
            item => item.path?.startsWith("/partner/listings")
        )).toBe(false);

        expect(result.filter(item => item.enabled)).toHaveLength(2);
    });

    it("blocks unapproved activities", () => {
        const result = commercialCapabilities(
            workspace("marketplace_seller", false), true
        );

        expect(result.every(item => !item.enabled)).toBe(true);
    });

    it("blocks non-operational workspaces", () => {
        const result = commercialCapabilities({
            ...workspace("marketplace_seller"),
            operational: false,
        }, true);

        expect(result.every(item => item.reason === "workspace"))
            .toBe(true);
    });

    it("respects management permissions", () => {
        const result = commercialCapabilities(
            workspace("marketplace_seller"), false
        );

        expect(result.every(item => item.reason === "permission"))
            .toBe(true);
    });

    it("does not duplicate capabilities for repeated activities", () => {
        const result = commercialCapabilities({
            type: "partner",
            operational: true,
            activities: [
                { code: "marketplace_seller", operational: false },
                { code: "marketplace_seller", operational: true },
            ],
        }, true);

        expect(result).toHaveLength(4);
    });

    it("does not invent missing activities", () => {
        expect(commercialCapabilities({
            type: "partner",
            operational: true,
        }, true)).toEqual([]);
    });
});