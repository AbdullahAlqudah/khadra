import api from "./api";
import { initializeCsrf } from "./csrfService";

const paymentManagementService = {
    async integrity() {
        const response = await api.get(
            "/admin/finance/transfer-integrity"
        );

        return response.data.data;
    },
    async history(publicId, page = 1) {
        const response = await api.get(
            `/admin/finance/transfers/${publicId}/history`,
            { params: { page } }
        );

        return response.data;
    },
    async methods() {
        const response = await api.get(
            "/marketplace/payment-methods"
        );

        return response.data.data;
    },
    async externalPayments() {
        const response = await api.get(
            "/admin/finance/external-payments"
        );

        return response.data.data;
    },

    async overview() {
        const response = await api.get(
            "/admin/finance/transfers/overview"
        );

        return response.data.data;
    },

    async transfers(params = {}) {
        const response = await api.get(
            "/admin/finance/transfers",
            { params }
        );

        return response.data;
    },

    async review(publicId, payload) {
        await initializeCsrf();
        const response = await api.post(
            `/admin/finance/transfers/${publicId}/review`,
            payload
        );

        return response.data.data;
    },

    async reconcile(publicId) {
        const response = await api.get(
            `/admin/finance/payment-reconciliation/${publicId}`
        );

        return response.data.data;
    },

    async customerTransfers(page = 1) {
        const response = await api.get(
            "/marketplace/transfers",
            { params: { page } }
        );

        return response.data;
    },

    async submitTransfer(orderPublicId, customerPublicId, payload) {
        await initializeCsrf();
        const response = await api.post(
            `/marketplace/transfers/orders/${orderPublicId}`,
            {
                ...payload,
                customer_public_id: customerPublicId,
            }
        );

        return response.data.data;
    },
};

export default paymentManagementService;