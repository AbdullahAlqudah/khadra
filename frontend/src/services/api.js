import axios from "axios";

const api = axios.create({
    baseURL: import.meta.env.VITE_API_URL,
    timeout: 30000,
    withCredentials: true,
    withXSRFToken: true,

    headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
    },
});

api.interceptors.request.use(
    (config) => {
        config.headers["Accept-Language"] =
            localStorage.getItem("khadra_locale") ||
            import.meta.env.VITE_DEFAULT_LOCALE ||
            "ar";

        return config;
    },

    (error) => Promise.reject(error)
);

export default api;