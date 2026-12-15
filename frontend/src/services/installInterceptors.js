import api from "./api";
import authService from "./authService";
import { useAuthStore } from "../stores/authStore";
import { useWorkspaceStore } from "../stores/workspaceStore";

let installed = false;
let pendingSessionCheck = null;

function verifySession() {
    const current = useAuthStore.getState();

    if (current.status !== "authenticated") {
        return Promise.resolve();
    }

    const userId = current.user?.id;

    if (pendingSessionCheck?.userId === userId) {
        return pendingSessionCheck.promise;
    }

    const check = {
        userId,
        promise: null,
    };

    check.promise = Promise.resolve()
        .then(() => authService.me())
        .catch((error) => {
            const auth = useAuthStore.getState();

            if (
                error?.response?.status === 401 &&
                auth.status === "authenticated" &&
                auth.user === current.user
            ) {
                auth.invalidateSession();
            }
        })
        .finally(() => {
            if (pendingSessionCheck === check) {
                pendingSessionCheck = null;
            }
        });

    pendingSessionCheck = check;

    return check.promise;
}

export function installInterceptors() {
    if (installed) {
        return;
    }

    installed = true;

    api.interceptors.request.use((config) => {
        const workspace =
            useWorkspaceStore.getState().activeWorkspace;

        if (workspace?.key) {
            config.headers.set(
                "X-Workspace-Key",
                workspace.key
            );
        }

        return config;
    });

    api.interceptors.response.use(
        (response) => response,

        async (error) => {
            const status = error?.response?.status;

            const url = String(
                error?.config?.url ?? ""
            ).split("?")[0].replace(/\/+$/, "");

            const authenticationEndpoint =
                /\/auth\/(?:login|logout|me|two-factor\/challenge)$/.test(url);

            if (status === 401 && !authenticationEndpoint) {
                await verifySession();
            }

            return Promise.reject(error);
        }
    );
}