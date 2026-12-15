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
    await user.click(await screen.findByRole("button", { name: "Record goods receipt" }));
    for (const [label, amount] of [["Accepted quantity", "1250"], ["Rejected quantity", "250"]]) {
        const input = screen.getByRole("spinbutton", { name: label });
        await user.clear(input);
        await user.type(input, amount);
    }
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
