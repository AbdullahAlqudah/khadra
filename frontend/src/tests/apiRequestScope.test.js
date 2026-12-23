import { describe, expect, it } from "vitest";
import {
    assertApiRequestTarget,
    captureRequestScope,
    createScopedReadCancellation,
    sameRequestSession,
    sameRequestScope,
    staleRead,
} from "../utils/apiRequestScope";

const baseURL = "http://localhost:8000/api/v1";

describe("Credentialed API request boundary", () => {
    it.each([
        "/auth/login", "/workspaces/customer%3AABC", "/catalog/products?q=a%20b",
        "/admin/reports/operational-activity", "health", "/files/example%20name.pdf",
    ])("allows local endpoint %s", url => {
        const config = { baseURL, url };
        expect(assertApiRequestTarget(config, baseURL)).toBe(config);
    });

    it.each([
        "https://external.example/x", "//external.example/x", " https://external.example/x",
        "/\\external.example/x", "data:text/html,example", "javascript:alert(1)",
        "/../secret", "/%2e%2e/secret", "/%5cexternal.example", "/%2fexternal.example",
        "/bad%xx", "/\npath", "", "?page=1",
    ])("rejects invalid or external targets: %s", url => {
        expect(() => assertApiRequestTarget({ baseURL, url }, baseURL)).toThrow();
    });

    it("rejects overriding the trusted origin even for relative paths", () => {
        expect(() => assertApiRequestTarget({
            baseURL: "https://external.example", url: "/auth/me",
        }, baseURL)).toThrow();
    });
});

describe("Session and workspace response isolation", () => {
    const user = { id: "A" };
    const auth = { status: "authenticated", user };
    const workspace = { key: "customer:A" };
    const scope = captureRequestScope(auth, workspace);
    const read = { url: "/garden", method: "get" };

    it("retains reads from the same session and workspace", () => {
        expect(sameRequestScope(scope, auth, workspace)).toBe(true);
        expect(staleRead(read, scope, auth, workspace)).toBe(false);
    });
    it("discards reads from a different workspace or signed-out session", () => {
        expect(staleRead(read, scope, auth, { key: "partner:B" })).toBe(true);
        expect(staleRead(read, scope, { status: "guest" }, null)).toBe(true);
    });
    it("does not treat a new login with the same user id as the previous session", () => {
        const newAuth = { status: "authenticated", user: { id: "A" } };
        expect(sameRequestSession(scope, newAuth)).toBe(false);
        expect(staleRead(read, scope, newAuth, workspace)).toBe(true);
    });
    it("does not redirect old errors to session validation for another workspace", () => {
        expect(sameRequestScope(scope, auth, { key: "partner:B" })).toBe(false);
    });
    it("leaves authentication, workspace selection and mutation response handling intact", () => {
        const guest = { status: "guest" };
        for (const config of [
            { method: "get", url: "/auth/me" },
            { method: "get", url: "/workspaces/customer%3AA" },
            { method: "post", url: "/garden" },
        ]) expect(staleRead(config, scope, guest, null)).toBe(false);
    });
    it("does not associate public guest requests with an authenticated scope", () => {
        expect(captureRequestScope({ status: "guest" }, null)).toBeNull();
        expect(staleRead(read, null, auth, workspace)).toBe(false);
    });
});


describe("Obsolete read cancellation", () => {
    const auth = { status: "authenticated", user: { id: "A" } };
    const workspace = { key: "customer:A" };
    const scope = captureRequestScope(auth, workspace);
    const read = { method: "get", url: "/garden" };

    it("shares a signal for the current scope and aborts it at a workspace change", () => {
        const cancellation = createScopedReadCancellation();
        const first = cancellation.signalFor(read, scope, auth, workspace);
        expect(cancellation.signalFor(read, scope, auth, workspace)).toBe(first);
        const other = { key: "partner:B" };
        cancellation.cancelObsolete(auth, other);
        expect(first.aborted).toBe(true);
        const next = cancellation.signalFor(read, captureRequestScope(auth, other), auth, other);
        expect(next.aborted).toBe(false);
        expect(next).not.toBe(first);
        cancellation.cancelObsolete({ status: "guest" }, null);
        expect(next.aborted).toBe(true);
    });

    it("does not abort mutations, caller-owned signals, or identity lifecycle calls", () => {
        const cancellation = createScopedReadCancellation();
        const caller = new AbortController();
        expect(cancellation.signalFor({ ...read, signal: caller.signal }, scope, auth, workspace))
            .toBe(caller.signal);
        expect(cancellation.signalFor({ method: "post", url: "/garden" }, scope, auth, workspace))
            .toBeUndefined();
        expect(cancellation.signalFor({ url: "/auth/me" }, scope, auth, workspace))
            .toBeUndefined();
        cancellation.cancelObsolete({ status: "guest" }, null);
        expect(caller.signal.aborted).toBe(false);
    });
});
