import axios from "axios";
import { assertApiRequestTarget } from "../utils/apiRequestScope";
import { resolveApiOrigin } from "../utils/apiOrigin";

export const API_ORIGIN = resolveApiOrigin(
    import.meta.env.VITE_API_URL,
    globalThis.location?.origin,
);

export const http = axios.create({
    baseURL: API_ORIGIN,
    withCredentials: true,
    withXSRFToken: true,
    timeout: 30000,

    headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
    },
});

const api = axios.create({
    baseURL: `${API_ORIGIN}/api/v1`,
    withCredentials: true,
    withXSRFToken: true,
    timeout: 30000,

    headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
    },
});

http.interceptors.request.use((config) =>
    assertApiRequestTarget(config, API_ORIGIN)
);

api.interceptors.request.use((config) => {
    assertApiRequestTarget(config, `${API_ORIGIN}/api/v1`);
    const language =
        document.documentElement.lang === "en" ? "en" : "ar";

    config.headers.set("Accept-Language", language);

    return config;
});

export { api };

export default api;