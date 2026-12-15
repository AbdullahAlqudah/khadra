import api from "./api";
import { initializeCsrf } from "./csrfService";

export const adminIdentityService = {
    async users(params = {}) {
        const response = await api.get("/admin/users", {
            params,
        });

        return {
            items: response.data.data,
            meta: response.data.meta,
        };
    },

    async user(publicId) {
        const response = await api.get(
            `/admin/users/${publicId}`
        );

        return response.data.data;
    },

    async updateStatus(publicId, status) {
        await initializeCsrf();

        const response = await api.patch(
            `/admin/users/${publicId}/status`,
            { status }
        );

        return response.data.data;
    },

    async assignAdmin(publicId, assigned) {
        await initializeCsrf();

        const response = await api.patch(
            `/admin/users/${publicId}/admin-role`,
            { assigned }
        );

        return response.data.data;
    },

    async roles() {
        const response = await api.get("/admin/roles");

        return response.data.data;
    },

    async permissions() {
        const response = await api.get("/admin/permissions");

        return response.data.data;
    },

    async updatePermissions(role, permissions) {
        await initializeCsrf();

        const response = await api.put(
            `/admin/roles/${role}/permissions`,
            { permissions }
        );

        return response.data.data;
    },
};

export default adminIdentityService;