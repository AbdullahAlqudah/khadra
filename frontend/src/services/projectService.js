import api from './api';
import { initializeCsrf } from './csrfService';

const base = '/admin/projects';

export const projectService = {
    async list(params = {}) {
        return (await api.get(base, { params })).data.data;
    },

    async show(id) {
        return (await api.get(`${base}/${id}`)).data.data;
    },

    async options(id) {
        return (await api.get(`${base}/${id}/options`)).data.data;
    },

    async create(payload) {
        await initializeCsrf();
        return (await api.post(base, payload)).data.data;
    },

    async action(id, action, payload) {
        await initializeCsrf();

        return (
            await api.post(`${base}/${id}/actions/${action}`, payload)
        ).data.data;
    },
};