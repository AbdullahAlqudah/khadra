import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen, waitFor, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import SupplierManagementPanel from "../components/partner/SupplierManagementPanel";
import service from "../services/supplierWorkspaceService";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({ i18n: { language: "en" }, t: (value) => value }),
}));
vi.mock("../services/supplierWorkspaceService", () => ({
    default: {
        products: vi.fn(), orders: vi.fn(), references: vi.fn(),
        archive: vi.fn(), save: vi.fn(), catalog: vi.fn(),
    },
}));
vi.mock("../components/partner/SupplierMovementHistory", () => ({
    default: () => null,
}));
vi.mock("../components/partner/SupplierPurchaseOrderDetails", () => ({
    default: () => null,
}));
vi.mock("../components/partner/SupplierCatalogSelector", () => ({
    default: () => null,
}));

const workspace = {
    key: "partner:uat-supplier",
    type: "partner",
    operational: true,
    activities: [{ code: "supplier", operational: true }],
};
const product = {
    public_id: "uat-product-one", sku: "UAT-KH-001", name_ar: "منتج تجريبي",
    name_en: "UAT Supply Product", unit: "kg", currency_id: 1,
    currency_code: { code: "JOD" }, unit_price: "2.500",
    available_quantity: "5.000", minimum_order_quantity: "1.000",
    lead_time_days: 1, status: "active", description: "", product_variant_id: null,
};
const archived = { ...product, public_id: "uat-archived", sku: "UAT-OLD",
    name_en: "Archived Product", status: "archived" };

function view(canManage = true) {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    return render(
        <QueryClientProvider client={client}>
            <SupplierManagementPanel workspace={workspace} canManage={canManage} />
        </QueryClientProvider>
    );
}

describe("supplier populated workspace", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        service.products.mockResolvedValue({ data: [product, archived], last_page: 1 });
        service.references.mockResolvedValue([{ id: 1, code: "JOD" }]);
        service.orders.mockResolvedValue({ data: [], last_page: 1 });
        service.archive.mockResolvedValue({});
        service.save.mockResolvedValue(product);
        service.catalog.mockResolvedValue([]);
    });
    afterEach(() => vi.restoreAllMocks());

    it("renders populated cards; only non-archived product can be archived", async () => {
        view();
        await screen.findByText("UAT Supply Product");
        const cards = screen.getAllByRole("article");
        const activeCard = cards.find(card => card.textContent.includes("UAT-KH-001"));
        const oldCard = cards.find(card => card.textContent.includes("UAT-OLD"));
        expect(within(activeCard).getByRole("button", { name: "Archive" })).toBeEnabled();
        expect(within(oldCard).queryByRole("button", { name: "Archive" })).not.toBeInTheDocument();
        expect(within(oldCard).getByRole("button", { name: "Archived - read only" })).toBeDisabled();
    });

    it("does not query or expose the workspace for read-only users", () => {
        view(false);
        expect(screen.queryByText("Supplier management")).not.toBeInTheDocument();
        expect(service.products).not.toHaveBeenCalled();
    });

    it("keeps the unit immutable on edit but allows creating a new supply unit", async () => {
        view();
        const user = userEvent.setup();
        await user.click(await screen.findByRole("button", { name: "Edit", exact: true }));
        expect(screen.getByLabelText("Supply unit")).toBeDisabled();
        await user.click(screen.getByRole("button", { name: "Cancel", exact: true }));
        await user.click(screen.getByRole("button", { name: "Add product", exact: true }));
        expect(screen.getByLabelText("Supply unit")).toBeEnabled();
    });

    it("archives the chosen item only after confirmation and refreshes the populated list", async () => {
        const confirm = vi.spyOn(window, "confirm").mockReturnValueOnce(false).mockReturnValueOnce(true);
        view();
        const user = userEvent.setup();
        await user.click(await screen.findByRole("button", { name: "Archive", exact: true }));
        expect(service.archive).not.toHaveBeenCalled();
        service.products.mockResolvedValue({ data: [{ ...product, status: "archived" }, archived], last_page: 1 });
        await user.click(screen.getByRole("button", { name: "Archive", exact: true }));
        await waitFor(() => expect(service.archive).toHaveBeenCalledWith(workspace.key, product.public_id));
        await waitFor(() => expect(screen.queryByRole("button", { name: "Archive", exact: true })).not.toBeInTheDocument());
        expect(confirm).toHaveBeenCalledTimes(2);
    });
});
