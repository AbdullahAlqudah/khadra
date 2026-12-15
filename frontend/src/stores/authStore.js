import { create } from "zustand";
import authService from "../services/authService";
import { normalizeApiError } from "../utils/apiErrors";
import { useWorkspaceStore } from "./workspaceStore";

let operationVersion = 0;

function clearWorkspaces() {
    useWorkspaceStore.getState().clear();
}

function extractUser(response) {
    const user = response?.data?.user ?? response?.data;

    if (
        !user ||
        typeof user !== "object" ||
        typeof user.id !== "string"
    ) {
        throw new Error("Invalid authenticated user response.");
    }

    return user;
}

export const useAuthStore = create((set, get) => ({
    user: null,
    status: "idle",
    initialized: false,
    loading: false,
    error: null,

    async initialize() {
        if (get().initialized || get().loading) {
            return;
        }

        const version = ++operationVersion;

        set({
            loading: true,
            error: null,
        });

        try {
            const response = await authService.me();
            const user = extractUser(response);

            if (version !== operationVersion) {
                return;
            }

            await useWorkspaceStore.getState().restore(user.id);

            if (version !== operationVersion) {
                return null;
            }

            set({
                user,
                status: "authenticated",
                initialized: true,
                loading: false,
            });
        } catch (error) {
            if (version !== operationVersion) {
                return;
            }

            const normalized = normalizeApiError(error);

            clearWorkspaces();

            set({
                user: null,
                status: normalized.status === 401
                    ? "guest"
                    : "unavailable",
                initialized: true,
                loading: false,
                error: normalized.status === 401
                    ? null
                    : normalized,
            });
        }
    },

    async login(credentials) {
        const version = ++operationVersion;

        clearWorkspaces();

        set({
            loading: true,
            error: null,
            user: null,
            status: "guest",
        });

        try {
            const response = await authService.login(credentials);

            if (version !== operationVersion) {
                return null;
            }

            const requiresTwoFactor =
                response?.data?.two_factor_required === true ||
                response?.two_factor_required === true;

            if (requiresTwoFactor) {
                set({
                    status: "two_factor_required",
                    loading: false,
                    initialized: true,
                });

                return {
                    requiresTwoFactor: true,
                };
            }

            const profile = await authService.me();
            const user = extractUser(profile);

            if (version !== operationVersion) {
                return null;
            }

            await useWorkspaceStore.getState().restore(user.id);

            if (version !== operationVersion) {
                return null;
            }

            set({
                user,
                status: "authenticated",
                initialized: true,
                loading: false,
            });

            return {
                requiresTwoFactor: false,
                user,
            };
        } catch (error) {
            if (version === operationVersion) {
                set({
                    user: null,
                    status: "guest",
                    loading: false,
                    error: normalizeApiError(error),
                });
            }

            throw error;
        }
    },

    async completeTwoFactor(payload) {
        if (get().status !== "two_factor_required") {
            throw new Error("No pending authentication challenge.");
        }

        const version = ++operationVersion;

        set({
            loading: true,
            error: null,
        });

        try {
            await authService.challenge(payload);

            const response = await authService.me();
            const user = extractUser(response);

            if (version !== operationVersion) {
                return null;
            }

            await useWorkspaceStore.getState().restore(user.id);

            if (version !== operationVersion) {
                return null;
            }

            set({
                user,
                status: "authenticated",
                initialized: true,
                loading: false,
            });

            return user;
        } catch (error) {
            if (version === operationVersion) {
                set({
                    loading: false,
                    error: normalizeApiError(error),
                });
            }

            throw error;
        }
    },

    async logout() {
        const version = ++operationVersion;

        set({
            loading: true,
            error: null,
        });

        try {
            await authService.logout();
        } catch (error) {
            const normalized = normalizeApiError(error);

            if (normalized.status !== 401) {
                if (version === operationVersion) {
                    set({
                        loading: false,
                        error: normalized,
                    });
                }

                throw error;
            }
        }

        if (version !== operationVersion) {
            return;
        }

        clearWorkspaces();

        set({
            user: null,
            status: "guest",
            initialized: true,
            loading: false,
            error: null,
        });
    },

    clearError() {
        set({ error: null });
    },

    invalidateSession() {
        operationVersion++;

        clearWorkspaces();

        set({
            user: null,
            status: "guest",
            initialized: true,
            loading: false,
            error: null,
        });
    },
}));

export default useAuthStore;