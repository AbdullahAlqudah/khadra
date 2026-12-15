import api from "./api";

export const workspaceService = {
    async list() {
        const response = await api.get("/workspaces");

        return response.data.data;
    },

    async show(key) {
        const response = await api.get(
            `/workspaces/${encodeURIComponent(key)}`
        );

        return response.data.data;
    },
};

export default workspaceService;