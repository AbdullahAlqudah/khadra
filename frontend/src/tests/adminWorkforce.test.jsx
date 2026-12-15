import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter } from "react-router-dom";
import { expect, it, vi } from "vitest";
import AdminWorkforcePage from "../pages/admin/AdminWorkforcePage";
import { saveWorkforce, workforceEmployees, workforceList } from "../services/adminWorkforceService";
import adminBusinessService from "../services/adminBusinessService";
import { useAuthStore } from "../stores/authStore";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));
vi.mock("../services/adminBusinessService", () => ({ default: { organizations: vi.fn() } }));
vi.mock("../services/adminWorkforceService", async (original) => ({
    ...await original(), workforceEmployees: vi.fn(), workforceList: vi.fn(), saveWorkforce: vi.fn(),
}));

async function open(module, action) {
    useAuthStore.setState({ user: { permissions: ["organizations.view", "employees.view", `${module}.view`, `${module}.${action}`] } });
    adminBusinessService.organizations.mockResolvedValue({ items: [{ public_id: "o", legal_name: "Khadra Farm" }] });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter><AdminWorkforcePage module={module} /></MemoryRouter>
    </QueryClientProvider>);
    await screen.findByRole("option", { name: "Khadra Farm" });
    await user.selectOptions(screen.getByLabelText("Organization"), "o");
    return user;
}

it("creates a team with the selected organization's department", async () => {
    workforceList.mockImplementation(async (path) => ({
        items: path.endsWith("/departments") ? [{ public_id: "d", name_en: "Operations" }] : [],
    }));
    const user = await open("teams", "create");
    await user.click(screen.getByRole("button", { name: "New team" }));
    await screen.findByRole("option", { name: "Operations" });
    await user.selectOptions(screen.getByLabelText("Department"), "d");
    await user.type(screen.getByLabelText("Code"), "FIELD-1");
    await user.type(screen.getByLabelText("Arabic name"), "الفريق الميداني");
    await user.type(screen.getByLabelText("English name"), "Field team");
    await user.click(screen.getByRole("button", { name: "Save" }));
    await screen.findByText("Saved.");
    expect(saveWorkforce).toHaveBeenCalledWith("post", "/admin/workforce/organizations/o/teams", expect.objectContaining({
        department_public_id: "d", code: "FIELD-1", team_type: "field",
    }));
});

it("rejects the selected employee's pending work log with a reason", async () => {
    workforceEmployees.mockResolvedValue({ items: [{ public_id: "e", name: "Maya", employee_number: "1" }] });
    workforceList.mockResolvedValue({ items: [{ public_id: "w", status: "pending", work_type: "field", worked_minutes: 60 }] });
    const user = await open("work_logs", "approve");
    await screen.findByRole("option", { name: /Maya/ });
    await user.selectOptions(screen.getByLabelText("Employee"), "e");
    await user.click(await screen.findByRole("button", { name: "Reject" }));
    await user.type(screen.getByLabelText("Rejection reason"), "Incorrect entry");
    await user.click(screen.getByRole("button", { name: "Save" }));
    await screen.findByText("Saved.");
    expect(saveWorkforce).toHaveBeenCalledWith("post", "/admin/workforce/organizations/o/employees/e/work-logs/w/decision", {
        status: "rejected", reason: "Incorrect entry",
    });
});
