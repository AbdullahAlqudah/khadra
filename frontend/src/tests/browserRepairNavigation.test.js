import { describe, expect, it } from "vitest";
import { commercialCapabilities } from "../utils/commercialCapabilities";
import { canContinuePartnerOnboarding, workspaceDestination } from "../utils/workspaceAccessRules";

const org = {
    key: "partner:demo", type: "partner", operational: true,
    owner_type: "organization", membership_role: "owner",
    activities: ["nursery", "service_provider", "supplier"].map(code => ({ code, operational: true })),
};
const map = (workspace, canManage = true) => Object.fromEntries(
    commercialCapabilities(workspace, canManage).map(item => [item.key, item])
);

describe("browser repair navigation", () => {
    it("routes eligible nursery and service cards to their actual scoped record sections", () => {
        const result = map(org);
        for (const [key, anchor] of Object.entries({
            nurseryInventory: "nursery-stock", production: "nursery-batches",
            services: "services-requests", bookings: "services-appointments",
        })) {
            expect(result[key]).toMatchObject({ enabled: true, path: "/partner/dashboard#kh-workspace-" + anchor });
        }
        expect(result.quotations).toMatchObject({ enabled: false, reason: "unavailable" });
        expect(result.quotations.path).toBeUndefined();
    });
    it("keeps unverified activities, non-operational workspaces and unauthorized members blocked", () => {
        expect(map(org, false).production.reason).toBe("permission");
        expect(map({ ...org, operational: false }).bookings.reason).toBe("workspace");
        expect(map({ ...org, membership_role: "member" }).production.reason).toBe("organizationScope");
        expect(map({ ...org, owner_type: "individual" }).services.enabled).toBe(false);
        expect(map({ ...org, activities: [{ code: "nursery", operational: false }] }).production.reason).toBe("activity");
        expect(map({ ...org, activities: [{ code: "supplier", operational: true }] }).services).toBeUndefined();
        expect(map({ ...org, type: "customer" })).toEqual({});
    });
    it("links the expert profile only for eligible individual partners", () => {
        const expert = { ...org, activities: [{ code: "agricultural_expert", operational: true }] };
        expect(map(expert).consultations).toMatchObject({ enabled: false, reason: "individualScope" });
        expect(map({ ...expert, owner_type: "individual" }).consultations)
            .toMatchObject({ enabled: true, path: "/partner/dashboard#kh-expert-profile" });
        expect(map({ ...expert, owner_type: "individual", operational: false }).consultations.enabled).toBe(false);
    });
    it("provides the existing registration entry for expert-only accounts without granting a workspace", () => {
        expect(canContinuePartnerOnboarding(["agricultural_expert"], [])).toBe(true);
        expect(canContinuePartnerOnboarding(["partner"], [])).toBe(true);
        expect(canContinuePartnerOnboarding(["customer"], [])).toBe(false);
        expect(canContinuePartnerOnboarding(["agricultural_expert", "admin"], [])).toBe(false);
        expect(canContinuePartnerOnboarding(["partner", "employee"], [])).toBe(false);
        expect(canContinuePartnerOnboarding(["agricultural_expert"], [{ type: "partner", operational: false }])).toBe(false);
        expect(canContinuePartnerOnboarding(null, [])).toBe(false);
        expect(canContinuePartnerOnboarding(["partner"], null)).toBe(false);
        expect(workspaceDestination({ type: "admin", operational: false })).toBe("/account/security");
    });
});
