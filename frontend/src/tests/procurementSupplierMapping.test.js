import { describe, expect, it } from "vitest";
import { buildSupplierOrderLines, supplierProductMatches } from "../utils/procurementSupplierMapping";

const product = { public_id: "01ARZ3NDEKTSV4RRFFQ69G5FAV", supplier_profile_id: 5, currency_id: 3,
    product_variant_id: 17, unit: "kg", unit_price: "2.500000" };
const line = { purchase_request_line_id: 10, product_variant_id: 17, quantity_milli: 2000, unit_price: "2.500000" };

describe("explicit managed procurement mapping", () => {
    it("sends the selected product and confirmed supplier unit", () => {
        expect(buildSupplierOrderLines([line], "managed", { 10: product }, 5, 3)).toEqual([{
            purchase_request_line_id: 10, quantity_milli: 2000, unit_price: "2.500000",
            supplier_product_public_id: product.public_id, supplier_unit: "kg",
        }]);
    });
    it("preserves manual procurement", () => {
        expect(buildSupplierOrderLines([line], "manual", {}, 5, 3)[0]).toMatchObject({
            supplier_product_public_id: null, supplier_unit: null,
        });
    });
    it.each([{ supplier_profile_id: 9 }, { currency_id: 9 }, { product_variant_id: 9 },
        { unit: "" }, { public_id: "invalid" }])("blocks out-of-scope product %j", change => {
        expect(supplierProductMatches({ ...product, ...change }, 5, 3, 17)).toBe(false);
    });
    it("blocks partial mapping instead of downgrading a managed order", () => {
        expect(buildSupplierOrderLines([line, { ...line, purchase_request_line_id: 11 }], "managed", { 10: product }, 5, 3)).toBeNull();
    });
    it.each([{ quantity_milli: 0 }, { quantity_milli: 1.5 }, { quantity_milli: 1000000001 },
        { unit_price: "1e3" }, { unit_price: "-3" }, { unit_price: "1000001" }, { unit_price: "1.1234567" }])(
        "rejects invalid quantity or price %j", change => {
            expect(buildSupplierOrderLines([{ ...line, ...change }], "manual", {}, 5, 3)).toBeNull();
        }
    );
});
