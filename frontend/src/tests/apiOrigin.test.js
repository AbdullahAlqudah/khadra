import { describe, expect, it } from "vitest";
import { resolveApiOrigin } from "../utils/apiOrigin";
import { assertApiRequestTarget } from "../utils/apiRequestScope";

describe("portable release API origin", () => {
    it("uses the browser origin for the explicit same-origin release", () => {
        const origin = resolveApiOrigin("/", "https://khadra.example.dev");
        expect(origin).toBe("https://khadra.example.dev");
        expect(assertApiRequestTarget({
            baseURL: origin + "/api/v1", url: "/users/me",
        }, origin + "/api/v1")).toBeTruthy();
    });
    it("preserves local default and explicit existing deployments", () => {
        expect(resolveApiOrigin(undefined)).toBe("http://localhost:8000");
        expect(resolveApiOrigin("http://127.0.0.1:8000/")).toBe("http://127.0.0.1:8000");
    });
    it("rejects unusable same-origin configuration", () => {
        expect(() => resolveApiOrigin("/", "file:///tmp")).toThrow();
        expect(() => resolveApiOrigin("/", "https://example.dev/path")).toThrow();
    });
});
