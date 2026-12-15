import api from "./api";

export const inventoryIntegrityService = {
    async inspect() {
        const response = await api.get(
            "/admin/inventory/integrity"
        );

        return response.data.data;
    },
};