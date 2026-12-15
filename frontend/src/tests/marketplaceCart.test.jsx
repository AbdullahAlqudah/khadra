import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter, Route, Routes } from "react-router-dom";
import { expect, it, vi } from "vitest";
import MarketplaceCartPage from "../pages/customer/MarketplaceCartPage";
import { marketplaceService } from "../services/marketplaceService";
import { useWorkspaceStore } from "../stores/workspaceStore";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/marketplaceService", async (original) => ({
    ...await original(), marketplaceService: {
        cart: vi.fn(), checkout: vi.fn(), order: vi.fn(), cancel: vi.fn(),
        simulatePayment: vi.fn(), destination: vi.fn(), receive: vi.fn(), requestReturn: vi.fn(),
    },
}));


vi.mock("../services/paymentManagementService", () => ({
    default: {
        methods: vi.fn().mockResolvedValue([
            {
                provider: "sandbox",
                available: true,
                simulation: true,
                name_en: "Sandbox payment",
                name_ar: "Sandbox payment",
            },
        ]),
    },
}));

it("reuses the checkout key after a lost response and displays the pending order", async () => {
    sessionStorage.clear();
    useWorkspaceStore.setState({ activeWorkspace: { type: "customer", public_id: "c", operational: true } });
    const line = { listing_public_id: "l", name_en: "Olive sapling", sku: "OL", currency: "JOD", decimal_places: 3, unit_price_minor: 2750, quantity: 1 };
    const order = { order: {
        public_id: "o", total_minor: 2750, currency: "JOD", decimal_places: 3,
        status: "pending_payment", expires_at: "2026-11-29T14:00:00Z",
    }, lines: [line] };
    marketplaceService.cart.mockResolvedValue([line]);
    marketplaceService.checkout.mockRejectedValueOnce(new Error("Connection interrupted")).mockResolvedValueOnce(order);
    marketplaceService.order.mockResolvedValue(order);
    marketplaceService.cancel.mockResolvedValue({ ...order, order: { ...order.order, status: "cancelled" } });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter initialEntries={["/customer/cart"]}>
            <Routes>
                <Route path="/customer/cart" element={<MarketplaceCartPage />} />
                <Route path="/customer/orders/:order" element={<MarketplaceCartPage />} />
            </Routes>
        </MemoryRouter>
    </QueryClientProvider>);
    await user.click(await screen.findByRole("button", { name: "Place order and hold stock" }));
    await screen.findByRole("alert");
    await user.click(screen.getByRole("button", { name: "Retry order" }));
    await screen.findByText("Stock is temporarily reserved. Online payment is currently unavailable.");
    expect(marketplaceService.checkout).toHaveBeenCalledTimes(2);
    expect(marketplaceService.checkout.mock.calls[1]).toEqual(marketplaceService.checkout.mock.calls[0]);
    expect(sessionStorage.getItem("khadra-checkout-c")).toBeNull();
    await user.click(screen.getByRole("button", { name: "Cancel order" }));
    await user.click(screen.getByRole("button", { name: "Confirm cancellation" }));
    await screen.findByText("Cancelled");
    expect(marketplaceService.cancel).toHaveBeenCalledWith("c", "o");
});

it("requests a return for a delivered item and refreshes its decision state", async () => {
    useWorkspaceStore.setState({ activeWorkspace: { type: "customer", public_id: "c", operational: true } });
    const order = {
        order: { public_id: "o", total_minor: 2750, currency: "JOD", decimal_places: 3, status: "paid" },
        lines: [{ line_id: 1, sku: "OL", name_en: "Olive sapling", quantity: 1, return_eligible: true }],
        returns: [],
    };
    marketplaceService.order.mockResolvedValueOnce(order).mockResolvedValue({
        ...order, returns: [{ public_id: "r", line_id: 1, name_en: "Olive sapling", quantity: 1, status: "requested" }],
    });
    marketplaceService.requestReturn.mockResolvedValue({ public_id: "r", status: "requested" });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter initialEntries={["/customer/orders/o"]}>
            <Routes><Route path="/customer/orders/:order" element={<MarketplaceCartPage />} /></Routes>
        </MemoryRouter>
    </QueryClientProvider>);
    await user.click(await screen.findByRole("button", { name: /Request return/ }));
    await user.type(screen.getByLabelText("Return reason"), "Damaged upon delivery");
    await user.click(screen.getByRole("button", { name: "Submit request" }));
    expect(await screen.findByText(/Olive sapling × 1 · Requested/)).toBeInTheDocument();
    expect(marketplaceService.requestReturn).toHaveBeenCalledWith("c", "o", 1, {
        quantity: 1, reason: "Damaged upon delivery", request_key: expect.any(String),
    });
});

it("saves the delivery destination for a paid order", async () => {
    useWorkspaceStore.setState({ activeWorkspace: { type: "customer", public_id: "c", operational: true } });
    marketplaceService.order.mockResolvedValue({
        order: { public_id: "o", total_minor: 2750, currency: "JOD", decimal_places: 3, status: "paid" },
        lines: [], shipping: { destination_saved: false, shipments: [] },
    });
    marketplaceService.destination.mockResolvedValue({ destination_saved: true, shipments: [] });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter initialEntries={["/customer/orders/o"]}>
            <Routes><Route path="/customer/orders/:order" element={<MarketplaceCartPage />} /></Routes>
        </MemoryRouter>
    </QueryClientProvider>);
    await user.type(await screen.findByLabelText("Recipient"), "Test recipient");
    await user.type(screen.getByLabelText("Phone"), "+962790000000");
    await user.type(screen.getByLabelText("Governorate"), "Amman");
    await user.type(screen.getByLabelText("Delivery address"), "Private test address");
    await user.click(screen.getByRole("button", { name: "Save delivery address" }));
    expect(await screen.findByText("Address saved. Awaiting dispatch.")).toBeInTheDocument();
    expect(marketplaceService.destination).toHaveBeenCalledWith("c", "o", {
        recipient: "Test recipient", phone: "+962790000000", governorate: "Amman", address: "Private test address",
    });
});

it("shows sandbox payment only when an order has the sandbox option", async () => {
    useWorkspaceStore.setState({ activeWorkspace: { type: "customer", public_id: "c", operational: true } });
    const order = { order: {
        public_id: "o", total_minor: 2750, currency: "JOD", decimal_places: 3,
        status: "pending_payment", expires_at: "2026-11-29T14:00:00Z",
    }, lines: [], sandbox_payment_available: true,
        payment_state: {
            state: "sandbox_available",
            sandbox_available: true,
            live_payment_available: false,
            verified_real_payment: false,
            requires_review: false,
        },
    };
    marketplaceService.order.mockResolvedValue(order);
    marketplaceService.simulatePayment.mockResolvedValue({
        ...order,
        order: {
            ...order.order,
            status: "paid",
        },
        sandbox_payment_available: false,
        payment_state: {
            state: "sandbox_paid",
            sandbox_available: false,
            live_payment_available: false,
            verified_real_payment: false,
            requires_review: false,
        },
    });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter initialEntries={["/customer/orders/o"]}>
            <Routes><Route path="/customer/orders/:order" element={<MarketplaceCartPage />} /></Routes>
        </MemoryRouter>
    </QueryClientProvider>);
    await user.click(await screen.findByRole("button", { name: "Simulate payment" }));
    expect(await screen.findByText(/^(Sandbox payment complete|Payment complete)$/)).toBeInTheDocument();
    expect(marketplaceService.simulatePayment).toHaveBeenCalledWith("c", "o");
});
