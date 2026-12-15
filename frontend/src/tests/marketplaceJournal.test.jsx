import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter } from "react-router-dom";
import { expect, it, vi } from "vitest";
import MarketplaceJournalPage from "../pages/admin/MarketplaceJournalPage";
import { marketplaceService } from "../services/marketplaceService";
import { useAuthStore } from "../stores/authStore";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/marketplaceService", () => ({ marketplaceService: { journal: vi.fn() } }));

it("filters journal entries by order and renders the debit and credit sides", async () => {
    const order = "01KHADRA000000000000000001";
    useAuthStore.setState({ user: { permissions: ["finance.view"] } });
    marketplaceService.journal.mockResolvedValueOnce({ data: [] }).mockResolvedValue({
        data: [{
            source_type: "capture", source_public_id: "capture-id", order_public_id: order, currency: "JOD",
            occurred_at: "2026-11-29 18:00:00", lines: [
                { account_code: "sandbox_clearing", name_en: "Sandbox clearing", debit_minor: 1200, credit_minor: 0 },
                { account_code: "unsettled_proceeds", name_en: "Unsettled proceeds", debit_minor: 0, credit_minor: 1200 },
            ],
        }],
    });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter><MarketplaceJournalPage /></MemoryRouter>
    </QueryClientProvider>);
    await screen.findByText("No journal entries found.");
    await user.type(screen.getByLabelText("Order ID"), order);
    await user.click(screen.getByRole("button", { name: "Filter" }));
    expect(await screen.findByRole("row", { name: "Sandbox clearing 1,200 0" })).toBeInTheDocument();
    expect(screen.getByRole("row", { name: "Unsettled proceeds 0 1,200" })).toBeInTheDocument();
    expect(marketplaceService.journal).toHaveBeenLastCalledWith(order, 1);
});
