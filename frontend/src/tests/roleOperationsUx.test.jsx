import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import RoleOperationsPanel from "../components/workforce/RoleOperationsPanel";
import api from "../services/api";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/api", () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock("../services/csrfService", () => ({ default: vi.fn() }));

const workspace = { key: "partner:one", type: "partner", operational: true, owner_type: "organization",
    membership_role: "owner", activities: [{ code: "nursery", operational: true }] };
const rows = [
    { public_id: "batch-1", reference: "BATCH-1", name_en: "Rose", initial_quantity: 10, lost_quantity: 2, stage: "growing", status: "active" },
    { public_id: "batch-2", reference: "BATCH-2", name_en: "Olive", initial_quantity: 10, lost_quantity: 0, stage: "ready", status: "closed" },
    { public_id: "batch-3", reference: "BATCH-3", name_en: "Lemon", initial_quantity: 5, lost_quantity: 0, stage: "ready", status: "closed" },
    { public_id: "batch-4", reference: "BATCH-4", name_en: "Mint", initial_quantity: 5, lost_quantity: 0, stage: "ready", status: "closed" },
];
function view() {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    return render(<QueryClientProvider client={client}><RoleOperationsPanel workspace={workspace} canManage/></QueryClientProvider>);
}
describe("populated role operations UX", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        vi.stubGlobal("crypto", { randomUUID: () => "stable-event-key" });
        api.get.mockResolvedValue({ data: { data: { species: [], stock: [], batches: rows } } });
    });
    afterEach(() => vi.unstubAllGlobals());
    it("searches only the rendered records and restores the list on clear", async () => {
        const user = userEvent.setup();
        view();
        await screen.findByText("BATCH-1");
        const search = screen.getByRole("searchbox", { name: /Search in Production batches/ });
        await user.type(search, "Olive");
        expect(screen.queryByText("BATCH-1")).not.toBeInTheDocument();
        expect(screen.getByText("BATCH-2")).toBeInTheDocument();
        await user.clear(search);
        await user.type(search, "not-found");
        expect(screen.getByText("No matching displayed records.")).toBeInTheDocument();
        await user.clear(search);
        expect(screen.getByText("BATCH-1")).toBeInTheDocument();
        expect(api.get).toHaveBeenCalledTimes(1);
    });
    it("confirms consequential operations and retains failed form values and request key", async () => {
        const user = userEvent.setup();
        api.post.mockRejectedValueOnce({ response: { status: 422, data: { errors: { quantity: ["Invalid"] } } } })
            .mockResolvedValueOnce({ data: { data: { public_id: "event" } } });
        view();
        await user.click(await screen.findByRole("button", { name: "Record loss" }));
        const quantity = screen.getByLabelText(/Lost quantity/);
        fireEvent.change(quantity, { target: { value: "2" } });
        await user.type(screen.getByLabelText(/Notes/), "Damaged seedlings");
        const checkbox = screen.getByRole("checkbox", { name: /I reviewed/ });
        expect(checkbox).toBeRequired();
        const submit = screen.getByRole("button", { name: "Confirm loss" });
        await user.click(submit);
        expect(api.post).not.toHaveBeenCalled();
        await user.click(checkbox);
        await user.click(submit);
        expect(await screen.findByRole("alert")).toHaveTextContent("Check the entered information");
        expect(quantity).toHaveValue(2);
        expect(quantity).toHaveAttribute("aria-invalid", "true");
        expect(screen.getByLabelText(/Notes/)).toHaveValue("Damaged seedlings");
        await user.click(submit);
        expect(await screen.findByText("Saved successfully.")).toBeInTheDocument();
        expect(api.post).toHaveBeenCalledTimes(2);
        expect(api.post.mock.calls[0][1].request_key).toBe(api.post.mock.calls[1][1].request_key);
        expect(api.post.mock.calls[1][2]).toEqual({ headers: { "X-Workspace-Key": workspace.key } });
        await waitFor(() => expect(api.get).toHaveBeenCalledTimes(2));
    });
});
