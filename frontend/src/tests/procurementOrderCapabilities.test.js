import { describe, expect, it } from "vitest";
import { procurementOrderCapabilities as capabilities } from "../utils/procurementOrderCapabilities";

const order = (status, supplierStatus, lines, canCancel = false) => ({
    order: { status }, supplier_response: supplierStatus ? { status: supplierStatus } : null,
    lines, workflow: { can_cancel: canCancel },
});
const manual = [{ supplier_product_id: null, supplier_unit: null }];
const managed = [{ supplier_product_id: 42, supplier_unit: "kg" }];

describe("procurement order workflow visibility", () => {
    it("allows manual receiving without a supplier response", () => {
        expect(capabilities(order("ordered", null, manual)).canReceive).toBe(true);
    });
    it.each(["declined", "unknown"])("blocks manual receiving for %s", status => {
        expect(capabilities(order("ordered", status, manual)).canReceive).toBe(false);
    });
    it.each([null, "accepted", "preparing", "declined"])("requires managed dispatch instead of %s", status => {
        expect(capabilities(order("ordered", status, managed)).canReceive).toBe(false);
    });
    it("allows managed dispatch and partial receipts", () => {
        expect(capabilities(order("partially_received", "dispatched", managed)).canReceive).toBe(true);
    });
    it("blocks incomplete and mixed mapping", () => {
        expect(capabilities(order("ordered", "dispatched", [...manual, ...managed])).canReceive).toBe(false);
        expect(capabilities(order("ordered", "dispatched", [{ supplier_product_id: 42 }])).mapping).toBe("incomplete");
    });
    it("blocks receipts on completed, cancelled and missing orders", () => {
        for (const status of ["received", "cancelled", "draft"]) {
            expect(capabilities(order(status, "dispatched", managed)).canReceive).toBe(false);
        }
        expect(capabilities(null).canReceive).toBe(false);
    });
    it("trusts explicit server cancellation hint only for valid states", () => {
        expect(capabilities(order("ordered", "accepted", manual, true)).canCancel).toBe(true);
        expect(capabilities(order("ordered", "dispatched", manual)).canCancel).toBe(false);
        expect(capabilities(order("partially_received", "dispatched", managed, true)).canCancel).toBe(false);
    });
});
