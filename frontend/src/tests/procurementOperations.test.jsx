import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { expect, it, vi } from "vitest";
import ProcurementOperationsPanel from "../components/admin/ProcurementOperationsPanel";
import { procurementService } from "../services/procurementService";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({
        i18n: { language: "en" },
    }),
}));

vi.mock("../services/procurementService", () => ({
    procurementService: {
        read: vi.fn(),
        write: vi.fn(),
    },
}));

it("opens an overdue purchase order from the operations queue", async () => {
    procurementService.read.mockImplementation(async (_, path) => {
        if (path === "operations-overview") {
            return {
                counts: { overdue_orders: 1 },
            };
        }

        return {
            data: [{
                record_id: 1,
                reference: "PO-1",
                status: "ordered",
                target_tab: "orders",
                target_public_id: "ORDER-1",
            }],
            current_page: 1,
            last_page: 1,
        };
    });

    const open = vi.fn();
    const user = userEvent.setup();

    render(
        <QueryClientProvider client={new QueryClient()}>
            <ProcurementOperationsPanel
                organization="ORG"
                ar={false}
                canPlan={false}
                onOpen={open}
            />
        </QueryClientProvider>
    );

    await user.click(screen.getByRole("button", {
        name: "View operations",
    }));

    await user.click(await screen.findByRole("button", {
        name: /Overdue orders/,
    }));

    await user.click(await screen.findByRole("button", {
        name: "Open related document",
    }));

    expect(open).toHaveBeenCalledWith("orders", "ORDER-1");

    expect(screen.queryByRole("button", {
        name: "Review replenishment policies",
    })).not.toBeInTheDocument();
});