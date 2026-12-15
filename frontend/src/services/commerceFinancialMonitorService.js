import api from "./api";

export const commerceFinancialMonitorService = {
    async inspect() {
        const response = await api.get(
            "/admin/finance/commerce-monitor"
        );

        return response.data.data;
    },
};