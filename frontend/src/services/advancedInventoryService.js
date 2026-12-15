import api from './api';
import { initializeCsrf } from './csrfService';

const base = (organization) =>
    `/admin/advanced-inventory/organizations/${organization}`;

export const canViewAdvancedInventory = (user) =>
    Boolean(
        user?.roles?.includes('super_admin') &&
        user?.permissions?.includes('organizations.view') &&
        user?.permissions?.includes('inventory.view')
    );

export const advancedInventoryService = {
    async list(organization, path, params = {}) {
        const response = await api.get(
            `${base(organization)}/${path}`,
            { params }
        );

        const result = response.data.data;

        return {
            items: result.data,
            meta: result,
        };
    },

    async show(organization, resource, id) {
        const response = await api.get(
            `${base(organization)}/documents/${resource}/${id}`
        );

        return response.data.data;
    },

    async write(organization, path, payload = {}, method = 'post') {
        await initializeCsrf();

        const response = await api[method](
            `${base(organization)}/${path}`,
            payload
        );

        return response.data.data;
    },
};
