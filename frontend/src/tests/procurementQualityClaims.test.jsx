import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { expect, it, vi } from "vitest";
import ProcurementQualityClaims from "../components/common/ProcurementQualityClaims";
import { procurementService } from "../services/procurementService";
import supplierService from "../services/supplierWorkspaceService";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({ i18n: { language: "en" } }),
}));

vi.mock("../services/procurementService", () => ({
    procurementService: { read: vi.fn(), write: vi.fn() },
}));

vi.mock("../services/supplierWorkspaceService", () => ({
    default: { qualityClaims: vi.fn(), respondToClaim: vi.fn() },
}));

const row = {
    receipt_line_id: 12,
    receipt_reference: "GR-1",
    order_reference: "PO-1",
    name_en: "Olive",
    sku: "OL-1",
    rejected_milli: 250,
    unit: "pc",
    inspection_notes: "Damaged",
};

it("opens a claim for a rejected receipt line", async () => {
    procurementService.read.mockResolvedValue({
        data: [row], current_page: 1, last_page: 1,
    });

    procurementService.write.mockResolvedValue({
        public_id: "CLAIM-1", status: "open",
    });

    const user = userEvent.setup();

    render(
        <QueryClientProvider client={new QueryClient()}>
            <ProcurementQualityClaims organization="ORG" canOpen />
        </QueryClientProvider>
    );

    await user.click(screen.getByRole("button", { name: "View claims" }));

    await user.type(await screen.findByLabelText("Notes"), "Damaged shipment");

    await user.click(screen.getByRole("button", { name: "Open claim" }));

    await waitFor(() => expect(procurementService.write).toHaveBeenCalledWith(
        "ORG",
        "quality-claims",
        {
            receipt_line_id: 12,
            notes: "Damaged shipment",
        }
    ));
});

it("lets the scoped supplier acknowledge a claim", async () => {
    supplierService.qualityClaims.mockResolvedValue({
        data: [{
            ...row,
            claim_public_id: "CLAIM-1",
            status: "open",
            opened_notes: "Rejected goods",
        }],
        current_page: 1,
        last_page: 1,
    });

    supplierService.respondToClaim.mockResolvedValue({ status: "acknowledged" });

    const user = userEvent.setup();

    render(
        <QueryClientProvider client={new QueryClient()}>
            <ProcurementQualityClaims workspaceKey="SUPPLIER" orderId="PO-1" />
        </QueryClientProvider>
    );

    await user.click(screen.getByRole("button", { name: "View claims" }));

    await user.type(await screen.findByLabelText("Notes"), "Confirmed damage");

    await user.click(screen.getByRole("button", { name: "Submit response" }));

    await waitFor(() => expect(supplierService.respondToClaim)
        .toHaveBeenCalledWith(
            "SUPPLIER", "PO-1", "CLAIM-1",
            { decision: "acknowledged", notes: "Confirmed damage" }
        ));
});
