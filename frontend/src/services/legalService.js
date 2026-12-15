import api from "./api";
import initializeCsrf from "./csrfService";

export const legalService = {
    async policies(language = "ar") {
        const response = await api.get("/legal/policies", {
            params: { language },
        });

        return response.data.data;
    },

    async policy(code, language = "ar") {
        const response = await api.get(
            `/legal/policies/${encodeURIComponent(code)}`,
            {
                params: { language },
            }
        );

        return response.data.data;
    },

    async pending() {
        const response = await api.get(
            "/legal/consents/pending"
        );

        return response.data.data;
    },

    async history(page = 1) {
        const response = await api.get(
            "/legal/consents/history",
            {
                params: { page },
            }
        );

        return response.data.data;
    },

    async record(publicId, payload) {
        await initializeCsrf();

        const response = await api.post(
            `/legal/consents/${encodeURIComponent(publicId)}`,
            payload
        );

        return response.data.data;
    },
};

export default legalService;