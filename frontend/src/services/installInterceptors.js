import { CanceledError } from "axios";
import api from "./api";
import authService from "./authService";
import { useAuthStore } from "../stores/authStore";
import { useWorkspaceStore } from "../stores/workspaceStore";
import {
    captureRequestScope,
    createScopedReadCancellation,
    sameRequestSession,
    sameRequestScope,
    staleRead,
} from "../utils/apiRequestScope";

let installed = false;
let pendingSessionCheck = null;
const requestScopes = new WeakMap();
const scopedReads = createScopedReadCancellation();

function verifySession(scope) {
    const current = useAuthStore.getState();

    if (!sameRequestSession(scope, current)) {
        return Promise.resolve();
    }

    if (pendingSessionCheck?.user === current.user) {
        return pendingSessionCheck.promise;
    }

    const check = { user: current.user, promise: null };
    check.promise = Promise.resolve()
        .then(() => {
            if (sameRequestSession(scope, useAuthStore.getState())) {
                return authService.me();
            }
        })
        .catch((error) => {
            const auth = useAuthStore.getState();
            if (error?.response?.status === 401 && sameRequestSession(scope, auth)) {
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

function requestIsStale(config, scope) {
    return staleRead(
        config,
        scope,
        useAuthStore.getState(),
        useWorkspaceStore.getState().activeWorkspace
    );
}

export function installInterceptors() {
    if (installed) return;
    installed = true;

    const cancelObsoleteReads = () => scopedReads.cancelObsolete(
        useAuthStore.getState(),
        useWorkspaceStore.getState().activeWorkspace
    );
    useAuthStore.subscribe(cancelObsoleteReads);
    useWorkspaceStore.subscribe(cancelObsoleteReads);

    api.interceptors.request.use((config) => {
        const workspace = useWorkspaceStore.getState().activeWorkspace;
        if (workspace?.key) {
            config.headers.set("X-Workspace-Key", workspace.key);
        } else {
            config.headers.delete("X-Workspace-Key");
        }
        const auth = useAuthStore.getState();
        const scope = captureRequestScope(auth, workspace);
        requestScopes.set(config, scope);
        const signal = scopedReads.signalFor(config, scope, auth, workspace);
        if (signal) config.signal = signal;
        return config;
    });

    api.interceptors.response.use(
        (response) => {
            if (requestIsStale(response.config, requestScopes.get(response.config))) {
                throw new CanceledError("The request belongs to a previous workspace or session.");
            }
            return response;
        },
        async (error) => {
            const config = error?.config;
            const scope = requestScopes.get(config);
            if (requestIsStale(config, scope)) {
                throw new CanceledError("The request belongs to a previous workspace or session.");
            }
            const url = String(config?.url ?? "").split("?")[0].replace(/\/+$/, "");
            const authenticationEndpoint =
                /\/auth\/(?:login|logout|me|two-factor\/challenge)$/.test(url);

            if (
                error?.response?.status === 401 &&
                !authenticationEndpoint &&
                sameRequestScope(
                    scope,
                    useAuthStore.getState(),
                    useWorkspaceStore.getState().activeWorkspace
                )
            ) {
                await verifySession(scope);
            }
            return Promise.reject(error);
        }
    );
}