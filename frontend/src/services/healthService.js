import api from "./api";

export const healthService = {
    async check() {
        try {
            const response = await api.get("/health");

            return response.data;
        } catch (error) {
            if (
                error.response?.status === 503 &&
                error.response?.data?.data?.status === "degraded"
            ) {
                return error.response.data;
            }

            throw error;
        }
    },
};