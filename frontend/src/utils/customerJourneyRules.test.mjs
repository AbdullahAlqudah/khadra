import { describe, it, expect } from "vitest";

import {
    customerJourneyGroups,
    cartLineCount,
    commerceStage,
    growingStage,
} from "./customerJourneyRules.js";

const actions = enabled =>
    customerJourneyGroups(enabled)
        .flatMap(group => group.actions);

describe("Customer journey rules", () => {
    it("includes marketplace for all customers", () => {
        expect(actions(false).some(
            row => row.path === "/catalog"
        )).toBe(true);
    });

    it("includes cart for operational customer workspaces", () => {
        expect(actions(true).some(
            row => row.path === "/customer/cart"
        )).toBe(true);
    });

    it("includes orders for operational customer workspaces", () => {
        expect(actions(true).some(
            row => row.path === "/customer/orders"
        )).toBe(true);
    });

    it("hides cart when shopping is unavailable", () => {
        expect(actions(false).some(
            row => row.path === "/customer/cart"
        )).toBe(false);
    });

    it("hides orders when shopping is unavailable", () => {
        expect(actions(false).some(
            row => row.path === "/customer/orders"
        )).toBe(false);
    });

    it("provides agricultural services", () => {
        expect(actions(false).some(
            row => row.path === "/agricultural-services"
        )).toBe(true);
    });

    it("provides garden management", () => {
        expect(actions(false).some(
            row => row.path === "/my-garden"
        )).toBe(true);
    });

    it("does not duplicate action destinations", () => {
        const paths = actions(true).map(row => row.path);

        expect(new Set(paths).size).toBe(paths.length);
    });

    it("counts actual cart lines", () => {
        expect(cartLineCount([
            { id: 1 },
            { id: 2 },
        ])).toBe(2);
    });

    it("distinguishes empty cart from missing data", () => {
        expect(cartLineCount([])).toBe(0);
        expect(cartLineCount(null)).toBeNull();
        expect(cartLineCount({})).toBeNull();
    });

    it("identifies catalog routes", () => {
        expect(commerceStage("/catalog")).toBe("catalog");
        expect(commerceStage("/catalog/rose")).toBe("catalog");
    });

    it("identifies shopping cart", () => {
        expect(commerceStage("/customer/cart")).toBe("cart");
    });

    it("identifies order history and details", () => {
        expect(commerceStage("/customer/orders")).toBe("orders");
        expect(commerceStage("/customer/orders/123")).toBe("orders");
    });

    it("rejects unrelated commerce paths", () => {
        expect(commerceStage("/admin/finance")).toBeNull();
        expect(commerceStage("/catalogue")).toBeNull();
    });

    it("identifies agricultural destinations", () => {
        expect(growingStage("/my-garden")).toBe("garden");
        expect(growingStage("/growing-advisor")).toBe("advisor");
        expect(growingStage("/encyclopedia")).toBe("encyclopedia");
        expect(growingStage("/agricultural-services")).toBe("services");
    });

    it("rejects unrelated agricultural destinations", () => {
        expect(growingStage("/customer/cart")).toBeNull();
    });
});