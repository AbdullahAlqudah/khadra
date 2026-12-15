import api from "./api";
import { initializeCsrf } from "./csrfService";

export const expertService = {
    async getProfile() {
        const response = await api.get(
            "/expert-profile"
        );

        return response.data.data;
    },

    async saveProfile(payload) {
        await initializeCsrf();

        const response = await api.put(
            "/expert-profile",
            payload
        );

        return response.data.data;
    },

    async specializations() {
        const response = await api.get(
            "/qualifications/specializations"
        );

        return response.data.data;
    },

    async qualifications(page = 1) {
        const response = await api.get(
            "/qualifications",
            {
                params: { page },
            }
        );

        const paginator = response.data.data;

        return {
            items: paginator.data,
            meta: {
                current_page: paginator.current_page,
                last_page: paginator.last_page,
                per_page: paginator.per_page,
                total: paginator.total,
            },
        };
    },

    async createQualification(payload) {
        await initializeCsrf();

        const response = await api.post(
            "/qualifications",
            payload
        );

        return response.data.data;
    },

    async requestQualificationVerification(publicId) {
        await initializeCsrf();

        const response = await api.post(
            `/qualifications/${publicId}/verification`
        );

        return response.data.data;
    },
};

export default expertService;