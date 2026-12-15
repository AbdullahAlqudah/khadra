import api from "./api";

const erpActionCenterService = {
    async overview() {
        const response = await api.get(
            "/admin/erp/action-center"
        );

        return response.data.data;
    },

    async stock(type, page = 1) {
        const response = await api.get(
            "/admin/erp/action-center/stock",
            { params: { type, page } }
        );

        return response.data;
    },

    async batches(type, page = 1) {
        const response = await api.get(
            "/admin/erp/action-center/batches",
            { params: { type, page } }
        );

        return response.data;
    },
};

export default erpActionCenterService;