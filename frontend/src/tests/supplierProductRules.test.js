import { describe, expect, it } from "vitest";

import {
    canManageSupplier,
    emptySupplierProduct,
    validSupplierProduct,
} from "../utils/supplierProductRules";

const workspace = {
    type: "partner",
    operational: true,
    activities: [{
        code: "supplier",
        operational: true,
    }],
};

const product = {
    ...emptySupplierProduct(),
    sku: "SUP-001",
    name_ar: "منتج",
    unit: "kg",
    currency_id: "1",
    unit_price: "5.250",
};

describe("Supplier management", () => {
    it("allows approved supplier managers", () => {
        expect(canManageSupplier(workspace, true)).toBe(true);
    });

    it("denies read-only members", () => {
        expect(canManageSupplier(workspace, false)).toBe(false);
    });

    it("denies inactive workspaces", () => {
        expect(canManageSupplier({
            ...workspace,
            operational: false,
        }, true)).toBe(false);
    });

    it("denies unapproved supplier activities", () => {
        expect(canManageSupplier({
            ...workspace,
            activities: [{
                code: "supplier",
                operational: false,
            }],
        }, true)).toBe(false);
    });

    it("denies marketplace-only sellers", () => {
        expect(canManageSupplier({
            ...workspace,
            activities: [{
                code: "marketplace_seller",
                operational: true,
            }],
        }, true)).toBe(false);
    });

    it("accepts valid products", () => {
        expect(validSupplierProduct(product)).toBe(true);
    });

    it("rejects empty products", () => {
        expect(validSupplierProduct(emptySupplierProduct())).toBe(false);
    });

    it("rejects negative prices", () => {
        expect(validSupplierProduct({
            ...product,
            unit_price: "-10",
        })).toBe(false);
    });

    it("rejects negative quantities", () => {
        expect(validSupplierProduct({
            ...product,
            available_quantity: "-1",
        })).toBe(false);
    });

    it("rejects zero minimum order quantities", () => {
        expect(validSupplierProduct({
            ...product,
            minimum_order_quantity: "0",
        })).toBe(false);
    });

    it("rejects excessive price precision", () => {
        expect(validSupplierProduct({
            ...product,
            unit_price: "1.1234567",
        })).toBe(false);
    });

    it("rejects unknown statuses", () => {
        expect(validSupplierProduct({
            ...product,
            status: "approved",
        })).toBe(false);
    });
});