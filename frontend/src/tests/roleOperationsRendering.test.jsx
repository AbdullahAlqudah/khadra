import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import RoleOperationsPanel from "../components/workforce/RoleOperationsPanel";
import api from "../services/api";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({ i18n: { language: "en" } }),
}));
vi.mock("../services/api", () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock("../services/csrfService", () => ({ default: vi.fn() }));

const nursery = { key: "partner:one", type: "partner", operational: true, owner_type: "organization",
    membership_role: "owner", activities: [{ code: "nursery", operational: true }] };
function view(workspace, canManage = true) {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    return render(<QueryClientProvider client={client}><RoleOperationsPanel workspace={workspace} canManage={canManage}/></QueryClientProvider>);
}
describe("scoped workspaces", () => {
    beforeEach(() => vi.clearAllMocks());
    it("does not request data for a partner without management access", () => {
        view(nursery, false);
        expect(api.get).not.toHaveBeenCalled();
        expect(screen.queryByText("Nursery production and stock")).not.toBeInTheDocument();
    });
    it("renders the nursery records and bounded actions", async () => {
        api.get.mockResolvedValue({ data: { data: { species: [], stock: [], batches: [
            { public_id: "batch", reference: "BATCH-1", name_en: "Rose", initial_quantity: 10, lost_quantity: 2, stage: "growing", status: "active" },
            { public_id: "closed", reference: "BATCH-2", name_en: "Olive", initial_quantity: 10, lost_quantity: 0, stage: "ready", status: "closed" },
        ] } } });
        view(nursery);
        expect(await screen.findByText("BATCH-1")).toBeInTheDocument();
        expect(screen.getByText("BATCH-2")).toBeInTheDocument();
        expect(screen.getAllByRole("button", { name: "Record loss" })).toHaveLength(1);
        expect(api.get).toHaveBeenCalledWith("/partner-operations/nursery", expect.objectContaining({ headers: { "X-Workspace-Key": nursery.key } }));
    });
    it("renders the employee personal work queue", async () => {
        api.get.mockResolvedValue({ data: { data: { schedules: [], attendance: [], logs: [], teams: [],
            tasks: [{ public_id: "task", name_en: "Project", title: "Inspect site", status: "pending" }] } } });
        view({ key: "employee:one", type: "employee", operational: true });
        expect(await screen.findByText("Inspect site")).toBeInTheDocument();
        expect(screen.getByRole("button", { name: "Submit work log" })).toBeEnabled();
        expect(screen.queryByText("Service requests and appointments")).not.toBeInTheDocument();
    });
});
