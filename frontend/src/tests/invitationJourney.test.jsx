import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter, Route, Routes } from "react-router-dom";
import { expect, it, vi } from "vitest";
import GuestRoute from "../components/auth/GuestRoute";
import LoginPage from "../pages/auth/LoginPage";
import TwoFactorPage from "../pages/auth/TwoFactorPage";
import AcceptInvitationPage from "../pages/organizations/AcceptInvitationPage";
import organizationService from "../services/organizationService";
import { useAuthStore } from "../stores/authStore";
import { invitationPath } from "../utils/organizationInvitation";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({ i18n: { language: "en" } }),
}));
vi.mock("../services/organizationService", () => ({
    default: { acceptInvitation: vi.fn() },
}));

it("preserves an emailed invitation through login and MFA for explicit acceptance", async () => {
    const token = "a".repeat(64);
    const account = { id: "user-id", email: "invitee@example.test" };
    useAuthStore.setState({
        initialized: true,
        status: "guest",
        login: vi.fn(async () => {
            useAuthStore.setState({ status: "two_factor_required" });
            return { requiresTwoFactor: true };
        }),
        completeTwoFactor: vi.fn(async () => {
            useAuthStore.setState({ status: "authenticated", user: account });
            return account;
        }),
    });
    organizationService.acceptInvitation.mockResolvedValue({ organization_public_id: "organization-id" });
    const user = userEvent.setup();

    render(
        <QueryClientProvider client={new QueryClient()}>
            <MemoryRouter initialEntries={[`${invitationPath}#token=${token}`]}>
                <Routes>
                    <Route path={invitationPath} element={<AcceptInvitationPage />} />
                    <Route element={<GuestRoute />}>
                        <Route path="/auth/login" element={<LoginPage />} />
                    </Route>
                    <Route path="/auth/two-factor" element={<TwoFactorPage />} />
                    <Route path="/account/organizations/:id" element={<h1>Organization details</h1>} />
                </Routes>
            </MemoryRouter>
        </QueryClientProvider>
    );

    await user.click(screen.getByRole("link", { name: "Continue" }));
    await user.type(await screen.findByLabelText("Email address"), account.email);
    await user.type(screen.getByLabelText("Password"), "ExamplePassword123!");
    await user.click(screen.getByRole("button", { name: "Sign in" }));

    await user.type(await screen.findByLabelText("Verification code"), "123456");
    await user.click(screen.getByRole("button", { name: "Verify and continue" }));
    expect(await screen.findByLabelText("Invitation token")).toHaveValue(token);
    expect(organizationService.acceptInvitation).not.toHaveBeenCalled();

    await user.click(screen.getByRole("button", { name: "Accept invitation" }));
    expect(await screen.findByRole("heading", { name: "Organization details" })).toBeInTheDocument();
    expect(organizationService.acceptInvitation).toHaveBeenCalledWith(token);
});
