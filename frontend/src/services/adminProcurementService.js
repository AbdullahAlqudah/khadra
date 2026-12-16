import api from './api';
import { initializeCsrf } from './csrfService';

const base = (organization) =>
    `/admin/procurement/organizations/${organization}`;

export const adminProcurementService = {
    async options(organization) {
        const response = await api.get(`${base(organization)}/options`);
        return response.data.data;
    },

    async list(organization, resource, page = 1) {
        const response = await api.get(
            `${base(organization)}/${resource}`,
            { params: { page } }
        );

        const result = response.data.data;

        return {
            items: result.data,
            meta: result,
        };
    },

    async show(organization, resource, id) {
        const response = await api.get(
            `${base(organization)}/${resource}/${id}`
        );

        return response.data.data;
    },

    async create(organization, resource, payload) {
        await initializeCsrf();

        const response = await api.post(
            `${base(organization)}/${resource}`,
            payload
        );

        return response.data.data;
    },

    async action(organization, resource, id, action, payload = {}) {
        await initializeCsrf();

        const response = await api.post(
            `${base(organization)}/${resource}/${id}/${action}`,
            payload
        );

        return response.data.data;
    },
};
