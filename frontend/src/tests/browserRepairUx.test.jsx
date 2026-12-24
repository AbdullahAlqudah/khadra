import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter } from "react-router-dom";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import CommercialWorkspace from "../components/partner/CommercialWorkspace";
import RoleOperationsPanel from "../components/workforce/RoleOperationsPanel";
import api from "../services/api";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/api", () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock("../services/csrfService", () => ({ default: vi.fn() }));

const workspace = {
    key: "partner:one", type: "partner", operational: true, owner_type: "organization",
    membership_role: "owner", activities: [{ code: "nursery", operational: true }],
};
function view() {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    return render(<QueryClientProvider client={client}><RoleOperationsPanel workspace={workspace} canManage/></QueryClientProvider>);
}
describe("browser repair role UX", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        vi.stubGlobal("crypto", { randomUUID: () => "demo-key" });
    });
    afterEach(() => vi.unstubAllGlobals());

    it("renders actual commercial navigation links for the existing nursery panels", () => {
        render(<MemoryRouter><CommercialWorkspace workspace={workspace} canManage/></MemoryRouter>);
        expect(screen.getByRole("link", { name: /Open.*Nursery inventory/ }))
            .toHaveAttribute("href", "/partner/dashboard#kh-workspace-nursery-stock");
        expect(screen.getByRole("link", { name: /Open.*Production/ }))
            .toHaveAttribute("href", "/partner/dashboard#kh-workspace-nursery-batches");
    });
    it("keeps existing production records readable but prevents an impossible create when no published plants exist", async () => {
        api.get.mockResolvedValue({ data: { data: {
            species: [], stock: [],
            batches: [{ public_id: "batch-1", reference: "BATCH-1", name_en: "Olive", initial_quantity: 10, lost_quantity: 0, status: "active", stage: "growing" }],
        } } });
        view();
        expect(await screen.findByText("No published plants available")).toBeInTheDocument();
        expect(screen.getByRole("button", { name: "New production batch" })).toBeDisabled();
        expect(screen.getByText("BATCH-1")).toBeInTheDocument();
        expect(screen.getByRole("button", { name: "Observation" })).toBeEnabled();
        expect(screen.queryByLabelText(/Published plant/)).not.toBeInTheDocument();
        expect(api.post).not.toHaveBeenCalled();
    });
    it("enables the same create form after a refreshed response includes a published plant", async () => {
        api.get.mockResolvedValueOnce({ data: { data: { species: [], stock: [], batches: [] } } })
            .mockResolvedValueOnce({ data: { data: { species: [{ public_id: "plant-one", name_en: "Olive" }], stock: [], batches: [] } } });
        const user = userEvent.setup();
        view();
        const create = await screen.findByRole("button", { name: "New production batch" });
        expect(create).toBeDisabled();
        await user.click(screen.getByRole("button", { name: "Refresh", exact: true }));
        await waitFor(() => expect(create).toBeEnabled());
        await user.click(create);
        expect(screen.getByLabelText(/Published plant/)).toBeRequired();
        expect(screen.getByRole("option", { name: "Olive" })).toBeInTheDocument();
        expect(api.post).not.toHaveBeenCalled();
    });
});
