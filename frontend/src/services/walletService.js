import api from "./api";

const walletService = {
    async financialReadiness() {
        const response = await api.get(
            "/admin/finance/financial-readiness"
        );

        return response.data.data;
    },

    async subscriptionReadiness(publicId) {
        const response = await api.get(
            `/my-operations/subscriptions/${publicId}/payment-readiness`
        );

        return response.data.data;
    },
    async accounts() {
        const response = await api.get("/wallet");
        return response.data;
    },

    async history(publicId, page = 1) {
        const response = await api.get(
            `/wallet/${publicId}/history`,
            { params: { page } }
        );

        return response.data;
    },

    async integrity() {
        const response = await api.get(
            "/admin/finance/wallet-integrity"
        );

        return response.data.data;
    },
};

export default walletService;