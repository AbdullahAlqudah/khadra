import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter } from "react-router-dom";
import { expect, it, vi } from "vitest";
import MarketplaceSettlementsPage from "../pages/partner/MarketplaceSettlementsPage";
import { marketplaceService } from "../services/marketplaceService";
import { useAuthStore } from "../stores/authStore";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/marketplaceService", async (original) => ({
    ...await original(), marketplaceService: { settlements: vi.fn(), recordSettlement: vi.fn() },
}));

it("requires confirmation and displays the reconciled seller balance", async () => {
    useAuthStore.setState({ user: { permissions: ["finance.view", "finance.approve"] } });
    const entry = { shipment_public_id: "s", order_public_id: "o" };
    const posted = { ...entry, public_id: "posted", currency: "JOD", currency_decimals: 3,
        gross_minor: 2900, refund_minor: 0, commission_minor: 109, net_minor: 2791 };
    marketplaceService.settlements.mockResolvedValueOnce({
        data: [entry], meta: { sandbox_available: true },
    }).mockResolvedValue({ data: [posted], meta: { sandbox_available: true } });
    marketplaceService.recordSettlement.mockResolvedValue(posted);
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter><MarketplaceSettlementsPage finance /></MemoryRouter>
    </QueryClientProvider>);
    await user.click(await screen.findByRole("button", { name: "Reconcile and record" }));
    expect(marketplaceService.recordSettlement).not.toHaveBeenCalled();
    await user.click(screen.getByRole("button", { name: "Confirm sandbox settlement" }));
    expect(await screen.findByText(/2\.791/)).toBeInTheDocument();
    expect(marketplaceService.recordSettlement).toHaveBeenCalledWith("s");
});
