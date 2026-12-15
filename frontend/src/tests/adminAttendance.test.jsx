import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter, Route, Routes } from "react-router-dom";
import { beforeEach, describe, expect, it, vi } from "vitest";
import AdminAttendancePage from "../pages/admin/AdminAttendancePage";
import { adminAttendanceService } from "../services/adminAttendanceService";
import adminBusinessService from "../services/adminBusinessService";
import { useAuthStore } from "../stores/authStore";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({ i18n: { language: "en" } }),
}));
vi.mock("../services/adminBusinessService", () => ({
    default: { organizations: vi.fn() },
}));
vi.mock("../services/adminAttendanceService", async (importOriginal) => ({
    ...await importOriginal(),
    adminAttendanceService: { employees: vi.fn(), records: vi.fn(), perform: vi.fn() },
}));

function openAttendance(permissions) {
    useAuthStore.setState({ user: { permissions } });
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    render(
        <QueryClientProvider client={queryClient}>
            <MemoryRouter initialEntries={["/admin/attendance"]}>
                <Routes>
                    <Route path="/admin/attendance" element={<AdminAttendancePage />} />
                    <Route path="/forbidden" element={<h1>Forbidden</h1>} />
                </Routes>
            </MemoryRouter>
        </QueryClientProvider>
    );
}

describe("attendance administration", () => {
    beforeEach(() => {
        adminBusinessService.organizations.mockResolvedValue({
            items: [{ public_id: "organization-id", legal_name: "Khadra Farm" }],
        });
        adminAttendanceService.employees.mockResolvedValue({
            items: [{ public_id: "employee-id", name: "Maya", employee_number: "E-101" }],
        });
        adminAttendanceService.records.mockResolvedValue({
            items: [{
                id: 42,
                work_date: "2026-11-29",
                check_in_at: "2026-11-29 05:00:00",
                check_out_at: "2026-11-29 13:00:00",
                worked_minutes: 450,
                status: "pending",
            }],
        });
        adminAttendanceService.perform.mockResolvedValue({ id: 42, status: "rejected" });
    });

    it("enforces the page's read permissions before loading organizations", () => {
        openAttendance(["attendance.view"]);

        expect(screen.getByRole("heading", { name: "Forbidden" })).toBeInTheDocument();
        expect(adminBusinessService.organizations).not.toHaveBeenCalled();
    });

    it("requires a reason, submits the decision, and refreshes records", async () => {
        const user = userEvent.setup();
        openAttendance(["organizations.view", "employees.view", "attendance.view", "attendance.approve"]);

        await screen.findByRole("option", { name: "Khadra Farm" });
        await user.selectOptions(screen.getByLabelText("Organization"), "organization-id");
        await screen.findByRole("option", { name: /Maya/ });
        await user.selectOptions(screen.getByLabelText("Employee"), "employee-id");
        await user.click(await screen.findByRole("button", { name: "Reject" }));

        await user.click(screen.getByRole("button", { name: "Confirm" }));
        expect(adminAttendanceService.perform).not.toHaveBeenCalled();
        await user.type(screen.getByLabelText("Rejection reason"), "Incorrect shift");
        await user.click(screen.getByRole("button", { name: "Confirm" }));

        await screen.findByText("Attendance updated.");
        expect(adminAttendanceService.perform).toHaveBeenCalledWith(
            "organization-id", "employee-id", "reject", 42, { reason: "Incorrect shift" }
        );
        await waitFor(() => expect(adminAttendanceService.records).toHaveBeenCalledTimes(2));
    });
});
