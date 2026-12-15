import api from './api';
import { initializeCsrf } from './csrfService';

export const invoiceService = {
    async list(admin, page = 1, resource = '') {
        const base = admin ? '/admin/invoices' : '/my-invoices';
        const path = resource ? `${base}/${resource}` : base;

        return (
            await api.get(path, { params: { page } })
        ).data.data;
    },

    async show(admin, id) {
        const base = admin ? '/admin/invoices' : '/my-invoices';

        return (await api.get(`${base}/${id}`)).data.data;
    },

    async issue(id) {
        await initializeCsrf();

        return (
            await api.post(`/admin/invoices/orders/${id}`)
        ).data.data;
    },

    async credit(id) {
        await initializeCsrf();

        return (
            await api.post(`/admin/invoices/returns/${id}`)
        ).data.data;
    },
};