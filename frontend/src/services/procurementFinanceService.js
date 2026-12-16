import api from './api';
import { initializeCsrf } from './csrfService';

const base = (organization) =>
    `/admin/procurement/organizations/${organization}`;

export const procurementFinanceService = {
    async show(organization, payable) {
        const response = await api.get(
            `${base(organization)}/payables/${payable}`
        );

        return response.data.data;
    },

    async submit(organization, payable, payload) {
        await initializeCsrf();

        const response = await api.post(
            `${base(organization)}/payables/${payable}/payments`,
            payload
        );

        return response.data.data;
    },

    async reject(organization, payable, payment, reviewNotes) {
        await initializeCsrf();

        const response = await api.post(
            `${base(organization)}/payables/${payable}/payments/${payment}/reject`,
            { review_notes: reviewNotes }
        );

        return response.data.data;
    },

    async confirmExternal(organization, payable, payment, payload) {
        await initializeCsrf();

        const response = await api.post(
            `${base(organization)}/payables/${payable}/payments/${payment}/confirm-external`,
            payload
        );

        return response.data.data;
    },

    async synchronize(organization, order) {
        await initializeCsrf();

        const response = await api.post(
            `${base(organization)}/orders/${order}/synchronize-payable`
        );

        return response.data.data;
    },

    async reconciliation(organization) {
        const response = await api.get(
            `${base(organization)}/financial-reconciliation`
        );

        return response.data.data;
    },
};