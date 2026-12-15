import axios from "axios";

export const API_ORIGIN = (
    import.meta.env.VITE_API_URL || "http://localhost:8000"
).replace(/\/+$/, "");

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

api.interceptors.request.use((config) => {
    const language =
        document.documentElement.lang === "en" ? "en" : "ar";

    config.headers.set("Accept-Language", language);

    return config;
});

export { api };

export default api;