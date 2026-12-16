import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import ProcurementFinancePanel from "../components/admin/ProcurementFinancePanel";
import ProcurementReconciliationPanel from "../components/admin/ProcurementReconciliationPanel";
import { procurementFinanceService as service } from "../services/procurementFinanceService";
import { useAuthStore } from "../stores/authStore";

vi.mock("../services/procurementFinanceService", () => ({
    procurementFinanceService: { show: vi.fn(), submit: vi.fn(), reject: vi.fn(), confirmExternal: vi.fn(), synchronize: vi.fn(), reconciliation: vi.fn() },
}));
const payable = { public_id: "PAY", accepted_amount_minor: 10000, paid_amount_minor: 2000,
    outstanding_amount_minor: 8000, status: "partially_paid" };
const data = { payable, currency: { code: "JOD", decimal_places: 3 },
    payments: [{ public_id: "P1", amount_minor: 1000, status: "pending_review", payment_channel: "direct", external_reference: "TEST-REF", can_review: true, can_confirm_external: true }] };

function view(permissions, summary = payable, roles = ["super_admin"]) {
    useAuthStore.setState({ user: { roles, permissions } });
    return render(<QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
        <ProcurementFinancePanel organization="ORG" order={{ public_id: "O", status: "partially_received" }} summary={summary} ar={false} />
        <ProcurementReconciliationPanel organization="ORG" ar={false} />
    </QueryClientProvider>);
}
describe("procurement finance controls", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        service.show.mockResolvedValue(data);
        service.submit.mockResolvedValue({});
        service.reconciliation.mockResolvedValue({ checked: 2, healthy: false,
            issues: [{ payable: "PAY", code: "outstanding_mismatch" }] });
    });
    it("does not query a payable for an unauthorized role", () => {
        view(["procurement.view"], payable, ["customer"]);
        expect(screen.queryByRole("heading", { name: "Payables & Payments" })).not.toBeInTheDocument();
        expect(service.show).not.toHaveBeenCalled();
    });
    it("renders balances but no write controls for a viewer", async () => {
        view(["procurement.view"]);
        expect(await screen.findByText("7.000 JOD", { exact: false })).toBeInTheDocument();
        expect(screen.queryByRole("button", { name: "Submit for review" })).not.toBeInTheDocument();
        expect(screen.queryByRole("button", { name: "Reject request" })).not.toBeInTheDocument();
    });
    it("submits exact JOD minor units and a trimmed reference for review", async () => {
        view(["procurement.view", "procurement.create"]);
        const user = userEvent.setup();
        await user.type(await screen.findByLabelText("Amount (JOD)"), "1.125");
        await user.type(screen.getByLabelText("Payment reference"), " REF-12 ");
        await user.click(screen.getByRole("button", { name: "Submit for review" }));
        await waitFor(() => expect(service.submit).toHaveBeenCalledWith("ORG", "PAY", {
            amount_minor: 1125, payment_channel: "direct", external_reference: "REF-12", notes: null,
            request_key: expect.any(String),
        }));
    });
    it("does not allow an amount above available balance", async () => {
        view(["procurement.view", "procurement.create"]);
        const user = userEvent.setup();
        await user.type(await screen.findByLabelText("Amount (JOD)"), "7.001");
        await user.type(screen.getByLabelText("Payment reference"), "REF");
        await user.click(screen.getByRole("button", { name: "Submit for review" }));
        expect(await screen.findByRole("alert")).toHaveTextContent("Check amount");
        expect(service.submit).not.toHaveBeenCalled();
    });
    it("allows synchronization only with approval permission", () => {
        view(["procurement.view"], null);
        expect(screen.queryByRole("button", { name: "Synchronize payable" })).not.toBeInTheDocument();
    });
    it("requires independent verification before confirming an external payment", async () => {
        service.confirmExternal.mockResolvedValue({});
        view(["procurement.view", "procurement.approve"]);

        const user = userEvent.setup();

        const confirm = await screen.findByRole("button", {
            name: "Confirm external payment",
        });

        expect(confirm).toBeDisabled();

        await user.type(
            screen.getByLabelText("Review notes"),
            "Verified external reference"
        );

        expect(confirm).toBeDisabled();

        await user.click(
            screen.getByRole("checkbox", {
                name: /I verified the completed external transfer/,
            })
        );

        expect(confirm).toBeEnabled();

        await user.click(confirm);

        await waitFor(() => expect(service.confirmExternal)
            .toHaveBeenCalledWith("ORG", "PAY", "P1", {
                review_notes: "Verified external reference",
                evidence_verified: true,
            }));
    });

    it("cannot confirm a platform payment", async () => {
        service.show.mockResolvedValue({
            ...data,
            payments: [{
                ...data.payments[0],
                payment_channel: "platform",
                can_confirm_external: false,
            }],
        });

        view(["procurement.view", "procurement.approve"]);

        await screen.findByRole("button", { name: "Reject request" });

        expect(screen.queryByRole("button", {
            name: "Confirm external payment",
        })).not.toBeInTheDocument();
    });

    it("does not show review controls for the submitter", async () => {
        service.show.mockResolvedValue({
            ...data,
            payments: [{
                ...data.payments[0],
                can_review: false,
                can_confirm_external: false,
            }],
        });

        view(["procurement.view", "procurement.approve"]);

        await screen.findByText("You cannot review this request.");

        expect(screen.queryByRole("button", {
            name: "Reject request",
        })).not.toBeInTheDocument();

        expect(screen.queryByRole("button", {
            name: "Confirm external payment",
        })).not.toBeInTheDocument();
    });

    it("checks reconciliation only on explicit request", async () => {
        view(["procurement.view"]);
        expect(service.reconciliation).not.toHaveBeenCalled();
        await userEvent.click(screen.getByRole("button", { name: "Check financial reconciliation" }));
        expect(await screen.findByText("Discrepancies require review.")).toBeInTheDocument();
        expect(service.reconciliation).toHaveBeenCalledWith("ORG");
    });
});
