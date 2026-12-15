import api from './api';

const base = '/admin/finance';

export const financeService = {
    async get(resource, params = {}) {
        return (
            await api.get(`${base}/${resource}`, { params })
        ).data.data;
    },
};