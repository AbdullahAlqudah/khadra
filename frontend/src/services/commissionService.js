import api from './api';
import { initializeCsrf } from './csrfService';

export const commissionService = {
    async list(params = {}) {
        return (await api.get('/admin/commissions', { params })).data.data;
    },

    async change(partner, payload) {
        await initializeCsrf();

        return (
            await api.post(`/admin/commissions/${partner}`, payload)
        ).data.data;
    },

    async history(partner, page = 1) {
        return (
            await api.get(`/admin/commissions/${partner}/history`, {
                params: { page },
            })
        ).data.data;
    },
};