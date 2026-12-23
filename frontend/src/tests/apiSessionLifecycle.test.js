import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import api from "../services/api";
import authService from "../services/authService";
import { installInterceptors } from "../services/installInterceptors";
import { useAuthStore } from "../stores/authStore";
import { useWorkspaceStore } from "../stores/workspaceStore";

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((yes, no) => {
        resolve = yes;
        reject = no;
    });
    return { promise, resolve, reject };
}

function unauthorized(config) {
    return Object.assign(new Error("Unauthenticated"), {
        config, response: { status: 401, data: {} },
    });
}

function delayedAdapter() {
    const entered = deferred();
    const result = deferred();
    return {
        entered, result,
        adapter: config => {
            entered.resolve(config);
            return result.promise;
        },
    };
}

describe("Authenticated API request lifecycle", () => {
    beforeEach(() => {
        installInterceptors();
        useAuthStore.setState({ status: "authenticated", user: { id: "demo" } });
        useWorkspaceStore.setState({ activeWorkspace: { key: "customer:demo" } });
    });

    afterEach(() => {
        useAuthStore.setState({ status: "guest", user: null });
        useWorkspaceStore.setState({ activeWorkspace: null });
        vi.restoreAllMocks();
    });

    it("cancels an in-flight previous-workspace read even if its adapter completes", async () => {
        const delayed = delayedAdapter();
        const pending = api.get("/garden", { adapter: delayed.adapter });
        const config = await delayed.entered.promise;
        expect(config.headers.get("X-Workspace-Key")).toBe("customer:demo");
        expect(config.signal.aborted).toBe(false);
        const checked = expect(pending).rejects.toMatchObject({ code: "ERR_CANCELED" });
        useWorkspaceStore.setState({ activeWorkspace: { key: "partner:demo" } });
        expect(config.signal.aborted).toBe(true);
        delayed.result.resolve({
            config, status: 200, statusText: "OK", data: { private: true }, headers: {},
        });
        await checked;
    });

    it("does not revalidate a new login because of a late previous-session mutation error", async () => {
        const me = vi.spyOn(authService, "me").mockResolvedValue({});
        const delayed = delayedAdapter();
        const pending = api.post("/garden", {}, { adapter: delayed.adapter });
        const config = await delayed.entered.promise;
        const checked = expect(pending).rejects.toMatchObject({ response: { status: 401 } });
        useAuthStore.setState({ status: "guest", user: null });
        useAuthStore.setState({ status: "authenticated", user: { id: "demo" } });
        delayed.result.reject(unauthorized(config));
        await checked;
        expect(me).not.toHaveBeenCalled();
        expect(useAuthStore.getState().status).toBe("authenticated");
    });

    it("coalesces concurrent unauthorized responses from the current session", async () => {
        const session = deferred();
        const me = vi.spyOn(authService, "me").mockReturnValue(session.promise);
        const adapter = async config => { throw unauthorized(config); };
        const first = expect(api.get("/garden", { adapter }))
            .rejects.toMatchObject({ response: { status: 401 } });
        const second = expect(api.get("/orders", { adapter }))
            .rejects.toMatchObject({ response: { status: 401 } });

        try {
            await vi.waitFor(() => expect(me).toHaveBeenCalledTimes(1));
        } finally {
            session.resolve({ success: true });
        }
        await Promise.all([first, second]);
        expect(me).toHaveBeenCalledTimes(1);
    });
});
