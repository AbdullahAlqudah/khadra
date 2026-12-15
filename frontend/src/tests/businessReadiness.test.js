import { describe, expect, it } from "vitest";
import { businessReadiness } from "../utils/businessReadiness";

describe("Business readiness", () => {
    it("does not treat verification as activation", () => {
        const result = businessReadiness({
            verification_status: "verified",
            status: "pending",
            operational: false,
        });

        expect(result.percentage).toBe(50);
        expect(result.operational).toBe(false);
    });

    it("keeps organization approval independent", () => {
        const result = businessReadiness({
            owner_type: "organization",
            verification_status: "verified",
            status: "active",
            organization_status: "pending",
            organization_verification_status: "unverified",
        });

        expect(result.total).toBe(4);
        expect(result.completed).toBe(2);
    });

    it("uses backend activity eligibility", () => {
        const result = businessReadiness({
            operational: true,
            activities: [
                { code: "supplier", operational: false },
                { code: "marketplace_seller", operational: true },
            ],
        });

        expect(result.operationalActivities).toHaveLength(1);
        expect(result.operationalActivities[0].code)
            .toBe("marketplace_seller");
    });

    it("handles unavailable statuses safely", () => {
        const result = businessReadiness(null);

        expect(result.completed).toBe(0);
        expect(result.percentage).toBe(0);
        expect(result.operational).toBe(false);
    });

    it("does not assume missing organization verification", () => {
        const result = businessReadiness({
            owner_type: "organization",
            verification_status: "verified",
            status: "active",
        });

        expect(result.percentage).toBe(50);
    });
});