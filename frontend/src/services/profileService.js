import api from "./api";
import initializeCsrf from "./csrfService";

export const profileService = {
    async getProfile() {
        const response = await api.get("/profile");
        return response.data.data;
    },

    async updateProfile(payload) {
        await initializeCsrf();

        const response = await api.patch("/profile", {
            name: payload.name.trim(),
        });

        return response.data.data;
    },

    async getPreferences() {
        const response = await api.get(
            "/profile/preferences"
        );

        return response.data.data;
    },

    async getPreferenceOptions() {
        const response = await api.get(
            "/profile/preference-options"
        );

        return response.data.data;
    },

    async updatePreferences(payload) {
        await initializeCsrf();

        const response = await api.patch(
            "/profile/preferences",
            payload
        );

        return response.data.data;
    },
};

export default profileService;