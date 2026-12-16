import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter } from "react-router-dom";
import { expect, it, vi } from "vitest";
import ProcurementPage from "../pages/admin/ProcurementPage";
import adminBusinessService from "../services/adminBusinessService";
import { procurementService } from "../services/procurementService";
import { useAuthStore } from "../stores/authStore";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/adminBusinessService", () => ({ default: { organizations: vi.fn() } }));
vi.mock("../services/procurementService", () => ({
    procurementService: { read: vi.fn(), write: vi.fn() },
}));

it("records a partial receipt against the selected purchase order", async () => {
    useAuthStore.setState({ user: { roles: ["super_admin"], permissions: ["organizations.view", "procurement.view", "procurement.create", "inventory.update"] } });
    adminBusinessService.organizations.mockResolvedValue({ items: [{ public_id: "o", legal_name: "Khadra Farm" }] });
    const order = {
        order: { public_id: "ORDER", reference: "ORDER", status: "ordered" },
        lines: [{ id: 1, sku: "OL", name_en: "Olive sapling", quantity_milli: 3000, received_milli: 0 }],
    };
    const receipt = { receipt: { public_id: "R1", reference: "DN-42", status: "posted" },
        lines: [{ id: 1, received_milli: 1500, accepted_milli: 1250, rejected_milli: 250 }] };
    procurementService.read.mockImplementation(async (_organization, path) => {
        if (path === "orders") return { data: [order.order] };
        if (path === "orders/ORDER") return order;
        if (path === "receipts/R1") return receipt;
        return { data: [] };
    });
    procurementService.write.mockResolvedValue(receipt);
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter><ProcurementPage /></MemoryRouter>
    </QueryClientProvider>);
    await screen.findByRole("option", { name: "Khadra Farm" });
    await user.selectOptions(screen.getByLabelText("Organization"), "o");
    await user.click(screen.getByRole("button", { name: "Purchase orders" }));
    await user.click(await screen.findByRole("button", { name: "ORDER" }));
    expect(await screen.findByRole("heading", { name: "Payables & Payments" })).toBeInTheDocument();
    await user.click(await screen.findByRole("button", { name: "Record goods receipt" }));
    for (const [label, amount] of [["Accepted quantity", "1250"], ["Rejected quantity", "250"]]) {
        const input = screen.getByRole("spinbutton", { name: label });
        await user.clear(input);
        await user.type(input, amount);
    }
    procurementService.write.mockClear();

    await user.click(screen.getByRole("button", { name: "Confirm" }));

    expect(await screen.findByRole("alert")).toHaveTextContent(
        "Rejected goods require inspection notes."
    );

    expect(procurementService.write).not.toHaveBeenCalled();

    await user.type(screen.getByLabelText("Inspection notes"), "Damaged");
    await user.click(screen.getByRole("button", { name: "Confirm" }));
    expect(await screen.findByRole("heading", { name: /DN-42/ })).toBeInTheDocument();
    expect(procurementService.write).toHaveBeenCalledWith("o", "receipts", {
        purchase_order_public_id: "ORDER", notes: null, request_key: expect.any(String), lines: [{
            purchase_order_line_id: 1, received_milli: 1500, accepted_milli: 1250, rejected_milli: 250,
            inspection_notes: "Damaged", batch_number: null, manufactured_at: null, expires_at: null,
        }],
    });
});

it("creates a managed purchase order from an approved request and selected supplier product", async () => {
    useAuthStore.setState({ user: { roles: ["super_admin"], permissions: ["organizations.view", "procurement.view", "procurement.create"] } });
    adminBusinessService.organizations.mockResolvedValue({ items: [{ public_id: "ORG", legal_name: "Khadra Farm" }] });
    procurementService.write.mockClear();
    const request = { request: { public_id: "REQ", reference: "REQ", status: "approved" },
        lines: [{ id: 99, product_variant_id: 17, sku: "OL", name_en: "Olive", quantity_milli: 4000, allocated_milli: 2000, remaining_milli: 2000 }] };
    const product = { public_id: "01ARZ3NDEKTSV4RRFFQ69G5FAV", supplier_profile_id: 5, currency_id: 3,
        product_variant_id: 17, sku: "SUP-OL", name_en: "Supplier olive", unit: "pc", unit_price: "2.500000",
        available_quantity: "20.000", minimum_order_quantity: "1.000", lead_time_days: 2 };
    const order = { order: { public_id: "PO", reference: "PO", status: "draft" }, lines: [] };
    procurementService.read.mockImplementation(async (_organization, path) => {
        if (path === "requests") return { data: [request.request] };
        if (path === "requests/REQ") return request;
        if (path === "options") return { suppliers: [{ id: 5, name: "Supplier A" }],
            warehouses: [{ id: 7, name_en: "Main", code: "MAIN" }], currencies: [{ id: 3, code: "JOD" }], variants: [] };
        if (path === "supplier-product-options") return { items: [product], truncated_variant_ids: [] };
        if (path === "orders/PO") return order;
        return { data: [] };
    });
    procurementService.write.mockResolvedValue(order);
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter><ProcurementPage /></MemoryRouter>
    </QueryClientProvider>);
    await screen.findByRole("option", { name: "Khadra Farm" });
    await user.selectOptions(screen.getByLabelText("Organization"), "ORG");
    await user.click(await screen.findByRole("button", { name: "REQ" }));
    await user.click(await screen.findByRole("button", { name: "Create purchase order" }));
    await screen.findByRole("option", { name: "Supplier A" });
    await user.selectOptions(screen.getByLabelText("Supplier"), "5");
    await user.selectOptions(screen.getByLabelText("Warehouse"), "7");
    await user.selectOptions(screen.getByLabelText("Currency"), "3");
    await user.selectOptions(screen.getByLabelText("Supply method"), "managed");
    await screen.findByRole("option", { name: /Supplier olive/ });
    await user.selectOptions(screen.getByLabelText("Supplier product"), product.public_id);
    const qty = screen.getByLabelText("Quantity in thousandths");
    expect(qty).toHaveAttribute("max", "2000");
    await user.clear(qty);
    await user.type(qty, "2000");
    await user.click(screen.getByRole("button", { name: "Confirm" }));
    expect(await screen.findByRole("heading", { name: /PO/ })).toBeInTheDocument();
    expect(procurementService.write).toHaveBeenCalledWith("ORG", "orders", expect.objectContaining({
        supplier_profile_id: 5, warehouse_id: 7, currency_id: 3,
        lines: [expect.objectContaining({ purchase_request_line_id: 99, quantity_milli: 2000,
            supplier_product_public_id: product.public_id, supplier_unit: "pc", unit_price: expect.any(String) })],
    }));
});
