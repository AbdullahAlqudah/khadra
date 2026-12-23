import { describe, expect, it, vi } from "vitest";
import api, { http } from "../services/api";

describe("Axios credential boundary wiring", () => {
    it("keeps local requests working and blocks external URL before adapter dispatch", async () => {
        const adapter = vi.fn(async config => ({
            status: 200, statusText: "OK", headers: {}, config, data: { success: true },
        }));
        const local = await api.get("/health", { adapter });
        expect(local.data.success).toBe(true);
        expect(adapter).toHaveBeenCalledTimes(1);
        await expect(api.get("https://external.example/", { adapter }))
            .rejects.toMatchObject({ code: "ERR_KHADRA_REQUEST_SCOPE" });
        expect(adapter).toHaveBeenCalledTimes(1);
    });

    it("guards the CSRF client against an overridden baseURL", async () => {
        const adapter = vi.fn(async config => ({
            status: 204, statusText: "No Content", headers: {}, config, data: "",
        }));
        const local = await http.get("/sanctum/csrf-cookie", { adapter });
        expect(local.status).toBe(204);
        await expect(http.get("/sanctum/csrf-cookie", {
            adapter, baseURL: "https://external.example",
        })).rejects.toMatchObject({ code: "ERR_KHADRA_REQUEST_SCOPE" });
        expect(adapter).toHaveBeenCalledTimes(1);
    });
});
