import api from "./api";

export const adminDashboardService = {
    async overview() {
        const response = await api.get(
            "/admin/dashboard/overview"
        );

        return response.data.data;
    },
};

export default adminDashboardService;