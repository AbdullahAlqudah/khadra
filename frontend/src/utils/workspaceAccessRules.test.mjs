import { describe, expect, it } from "vitest";

import {
    validWorkspaceType,
    safeWorkspaceReturn,
    workspaceDestination,
    hasBusinessAccountAccess,
    verifiedWorkspace,
} from "./workspaceAccessRules.js";

describe("Workspace access rules", () => {
    it("accepts supported workspace types", () => {
        for (const type of [
            "customer", "partner", "employee", "admin"
        ]) {
            expect(validWorkspaceType(type)).toBe(true);
        }
    });

    it("rejects unsupported workspace types", () => {
        expect(validWorkspaceType("unknown")).toBe(false);
        expect(validWorkspaceType(null)).toBe(false);
    });

    it("preserves valid internal destinations", () => {
        expect(
            safeWorkspaceReturn(
                "/customer/orders?page=2#details",
                "customer"
            )
        ).toBe("/customer/orders?page=2#details");
    });

    it.each([
        "https://example.com",
        "//example.com",
        "/admin/dashboard",
        "/customer/../admin/dashboard",
        "/customer/%2e%2e/admin/dashboard",
        "/customer/\\admin",
        "/customer//orders",
        "/customer/\norders",
    ])("rejects unsafe return destination %s", value => {
        expect(
            safeWorkspaceReturn(value, "customer")
        ).toBeNull();
    });

    it("rejects invalid workspace prefixes", () => {
        expect(
            safeWorkspaceReturn("/unknown/dashboard", "unknown")
        ).toBeNull();
    });

    it("uses the correct dashboard fallback", () => {
        expect(workspaceDestination({
            type: "partner",
            operational: true,
        }, "/admin/dashboard")).toBe("/partner/dashboard");
    });

    it("preserves administrator security setup", () => {
        expect(workspaceDestination({
            type: "admin",
            operational: false,
        }, "/admin/dashboard")).toBe("/account/security");
    });

    it("handles missing workspaces", () => {
        expect(workspaceDestination(null))
            .toBe("/workspaces");
    });

    it("permits users with customer and partner roles", () => {
        expect(hasBusinessAccountAccess([
            "customer", "partner",
        ])).toBe(true);
    });

    it("permits agricultural experts", () => {
        expect(hasBusinessAccountAccess([
            "agricultural_expert",
        ])).toBe(true);
    });

    it("does not grant business access to customer-only users", () => {
        expect(hasBusinessAccountAccess([
            "customer",
        ])).toBe(false);
    });

    it("does not grant business access to admin-only users", () => {
        expect(hasBusinessAccountAccess([
            "admin", "super_admin",
        ])).toBe(false);
    });

    it("rejects malformed role lists", () => {
        expect(hasBusinessAccountAccess(null)).toBe(false);
        expect(hasBusinessAccountAccess("partner")).toBe(false);
    });

    it("accepts a verified operational workspace", () => {
        expect(verifiedWorkspace(
            { key: "customer:1", type: "customer" },
            {
                key: "customer:1",
                type: "customer",
                operational: true,
            }
        )).toBe(true);
    });

    it("rejects mismatched workspace identities", () => {
        expect(verifiedWorkspace(
            { key: "customer:1", type: "customer" },
            {
                key: "customer:2",
                type: "customer",
                operational: true,
            }
        )).toBe(false);
    });

    it("rejects unavailable workspace responses", () => {
        expect(verifiedWorkspace(
            { key: "customer:1", type: "customer" },
            null
        )).toBe(false);
    });

    it("rejects non-operational automatic selection", () => {
        expect(verifiedWorkspace(
            { key: "admin:1", type: "admin" },
            {
                key: "admin:1",
                type: "admin",
                operational: false,
            }
        )).toBe(false);
    });
});