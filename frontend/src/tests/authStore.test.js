import {
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from "vitest";

import authService from "../services/authService";
import { useAuthStore } from "../stores/authStore";
import { useWorkspaceStore } from "../stores/workspaceStore";

vi.mock("../services/authService", () => ({
    default: {
        login: vi.fn(),
        me: vi.fn(),
        logout: vi.fn(),
        challenge: vi.fn(),
    },
}));

const user = {
    id: "01KHADRA000000000000000001",
    name: "Test User",
    email: "test@example.com",
    status: "active",
    email_verified: true,
    roles: ["customer"],
    permissions: ["dashboard.customer"],
};

describe("KHADRA authentication store", () => {
    beforeEach(() => {
        vi.resetAllMocks();

        useAuthStore.getState().invalidateSession();

        useAuthStore.setState({
            status: "idle",
            initialized: false,
            loading: false,
            error: null,
        });
    });

    it("initializes an authenticated session", async () => {
        authService.me.mockResolvedValue({
            success: true,
            data: user,
        });

        await useAuthStore.getState().initialize();

        expect(
            useAuthStore.getState().status
        ).toBe("authenticated");

        expect(
            useAuthStore.getState().user.id
        ).toBe(user.id);
    });

    it("initializes a guest session after HTTP 401", async () => {
        authService.me.mockRejectedValue({
            response: {
                status: 401,
            },
        });

        await useAuthStore.getState().initialize();

        expect(
            useAuthStore.getState().status
        ).toBe("guest");
    });

    it("distinguishes server failure from a guest session", async () => {
        authService.me.mockRejectedValue({
            response: {
                status: 503,
            },
        });

        await useAuthStore.getState().initialize();

        expect(
            useAuthStore.getState().status
        ).toBe("unavailable");
    });

    it("authenticates using the backend resource id", async () => {
        authService.login.mockResolvedValue({
            success: true,
            data: {
                two_factor_required: false,
                user,
            },
        });

        authService.me.mockResolvedValue({
            success: true,
            data: user,
        });

        const result = await useAuthStore.getState().login({
            email: user.email,
            password: "TestPassword123!",
        });

        expect(result.requiresTwoFactor).toBe(false);

        expect(
            useAuthStore.getState().status
        ).toBe("authenticated");
    });

    it("requires a two-factor challenge", async () => {
        authService.login.mockResolvedValue({
            success: true,
            data: {
                two_factor_required: true,
                user: null,
            },
        });

        const result = await useAuthStore.getState().login({
            email: user.email,
            password: "TestPassword123!",
        });

        expect(result.requiresTwoFactor).toBe(true);

        expect(
            useAuthStore.getState().status
        ).toBe("two_factor_required");

        expect(authService.me).not.toHaveBeenCalled();
    });

    it("completes a valid two-factor challenge", async () => {
        useAuthStore.setState({
            status: "two_factor_required",
        });

        authService.challenge.mockResolvedValue({
            success: true,
        });

        authService.me.mockResolvedValue({
            success: true,
            data: user,
        });

        await useAuthStore
            .getState()
            .completeTwoFactor({
                code: "123456",
            });

        expect(
            useAuthStore.getState().status
        ).toBe("authenticated");
    });

    it("clears authentication and workspace on logout", async () => {
        useAuthStore.setState({
            user,
            status: "authenticated",
        });

        useWorkspaceStore.setState({
            activeWorkspace: {
                key: "customer:test",
                type: "customer",
            },
        });

        authService.logout.mockResolvedValue({
            success: true,
        });

        await useAuthStore.getState().logout();

        expect(useAuthStore.getState().user).toBeNull();

        expect(
            useWorkspaceStore.getState().activeWorkspace
        ).toBeNull();

        expect(
            useAuthStore.getState().status
        ).toBe("guest");
    });
});