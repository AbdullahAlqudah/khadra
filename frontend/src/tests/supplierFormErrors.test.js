import { describe, expect, it } from "vitest";

import {
    supplierFormErrors,
} from "../utils/supplierFormErrors";

import {
    emptySupplierProduct,
    validSupplierProduct,
} from "../utils/supplierProductRules";

const product = {
    ...emptySupplierProduct(),
    sku: "SUP-001",
    name_ar: "منتج",
    unit: "kg",
    currency_id: "1",
    unit_price: "5",
};

describe("Supplier form errors", () => {
    it("extracts Laravel validation errors", () => {
        expect(supplierFormErrors({
            response: {
                status: 422,
                data: {
                    errors: {
                        sku: ["SKU already exists."],
                    },
                },
            },
        })).toEqual({
            sku: "SKU already exists.",
        });
    });

    it("ignores non-validation responses", () => {
        expect(supplierFormErrors({
            response: {
                status: 500,
                data: {
                    errors: {
                        sku: ["Internal error"],
                    },
                },
            },
        })).toEqual({});
    });

    it("handles missing error data", () => {
        expect(supplierFormErrors(null)).toEqual({});
    });

    it("ignores unknown fields", () => {
        expect(supplierFormErrors({
            response: {
                status: 422,
                data: {
                    errors: {
                        internal_id: ["Invalid"],
                    },
                },
            },
        })).toEqual({});
    });

    it("rejects excessive SKU length", () => {
        expect(validSupplierProduct({
            ...product,
            sku: "A".repeat(81),
        })).toBe(false);
    });

    it("rejects fractional currency IDs", () => {
        expect(validSupplierProduct({
            ...product,
            currency_id: "1.5",
        })).toBe(false);
    });

    it("rejects oversized descriptions", () => {
        expect(validSupplierProduct({
            ...product,
            description: "A".repeat(3001),
        })).toBe(false);
    });

    it("accepts valid product data", () => {
        expect(validSupplierProduct(product)).toBe(true);
    });
});