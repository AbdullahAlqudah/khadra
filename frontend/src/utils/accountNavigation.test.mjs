import { describe, expect, it } from "vitest";

import {
    accountNavigationPolicy,
    visibleAccountLinks,
} from "./accountNavigation.js";

const links = [
    { to: "/account/profile" },
    { to: "/account/security" },
    { to: "/account/preferences" },
    { to: "/account/organizations" },
    { to: "/account/verification" },
    { to: "/account/partner" },
];

describe("Account navigation", () => {
    it("limits ordinary customers to personal account links", () => {
        const policy = accountNavigationPolicy(
            { roles: ["customer"] },
            { type: "customer", operational: true }
        );

        expect(visibleAccountLinks(links, policy))
            .toEqual(links.slice(0, 3));
    });

    it("returns customers to their dashboard", () => {
        expect(accountNavigationPolicy(
            { roles: ["customer"] },
            { type: "customer", operational: true }
        ).dashboard).toBe("/customer/dashboard");
    });

    it("preserves partner account management", () => {
        const policy = accountNavigationPolicy(
            { roles: ["customer", "partner"] },
            { type: "partner", operational: true }
        );

        expect(visibleAccountLinks(links, policy))
            .toEqual(links);
    });

    it("respects the active workspace of multi-role users", () => {
        const policy = accountNavigationPolicy(
            { roles: ["customer", "partner"] },
            { type: "customer", operational: true }
        );

        expect(policy.organizations).toBe(false);
        expect(policy.verification).toBe(false);
    });

    it("does not grant employees partner navigation", () => {
        const policy = accountNavigationPolicy(
            { roles: ["employee"] },
            { type: "employee", operational: true }
        );

        expect(policy.organizations).toBe(false);
        expect(policy.dashboard).toBe("/employee/dashboard");
    });

    it("does not expose business links to administrators", () => {
        const policy = accountNavigationPolicy(
            { roles: ["super_admin"] },
            { type: "admin", operational: true }
        );

        expect(policy.verification).toBe(false);
        expect(policy.dashboard).toBe("/admin/dashboard");
    });

    it("does not bypass administrator security setup", () => {
        expect(accountNavigationPolicy(
            { roles: ["super_admin"] },
            { type: "admin", operational: false }
        ).dashboard).toBe("/workspaces");
    });

    it("handles absent workspace safely", () => {
        expect(accountNavigationPolicy(null, null))
            .toEqual({
                organizations: false,
                verification: false,
                partnerRegistration: false,
                dashboard: "/workspaces",
            });
    });

    it("rejects unsupported workspace destinations", () => {
        expect(accountNavigationPolicy(
            {},
            { type: "unknown", operational: true }
        ).dashboard).toBe("/workspaces");
    });

    it("requires a business role for partner links", () => {
        expect(accountNavigationPolicy(
            { roles: ["customer"] },
            { type: "partner", operational: true }
        ).organizations).toBe(false);
    });

    it("supports agricultural expert business accounts", () => {
        expect(accountNavigationPolicy(
            { roles: ["agricultural_expert"] },
            { type: "partner", operational: true }
        ).verification).toBe(true);
    });
});