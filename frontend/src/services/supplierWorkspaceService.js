import api from "./api";
import initializeCsrf from "./csrfService";

function config(key, params = {}) {
    return {
        headers: {
            "X-Supplier-Workspace": key,
        },
        params,
    };
}

const base = "/supplier-workspace";

const supplierWorkspaceService = {
    async products(key, params) {
        const response = await api.get(
            `${base}/products`, config(key, params)
        );

        return response.data;
    },

    async movements(key, publicId, page = 1) {
        const response = await api.get(
            `${base}/products/${encodeURIComponent(publicId)}/movements`,
            config(key, { page })
        );

        return response.data;
    },

    async references(key) {
        const response = await api.get(
            `${base}/references`, config(key)
        );

        return response.data.data;
    },

    async orderResponse(key, publicId) {
        const response = await api.get(
            `${base}/purchase-orders/${encodeURIComponent(publicId)}/response`,
            config(key)
        );

        return response.data.data;
    },

    async respondToOrder(key, publicId, payload) {
        await initializeCsrf();

        const response = await api.post(
            `${base}/purchase-orders/${encodeURIComponent(publicId)}/response`,
            payload,
            config(key)
        );

        return response.data.data;
    },

    async order(key, publicId) {
        const response = await api.get(
            `${base}/purchase-orders/${encodeURIComponent(publicId)}`,
            config(key)
        );

        return response.data.data;
    },

    async qualityClaims(key, publicId, page = 1) {
        const response = await api.get(
            `${base}/purchase-orders/${encodeURIComponent(publicId)}/quality-claims`,
            config(key, { page })
        );

        return response.data.data;
    },

    async respondToClaim(key, publicId, claim, payload) {
        await initializeCsrf();

        const response = await api.post(
            `${base}/purchase-orders/${encodeURIComponent(publicId)}/quality-claims/${encodeURIComponent(claim)}/response`,
            payload,
            config(key)
        );

        return response.data.data;
    },

    async catalog(key, search) {
        const response = await api.get(
            `${base}/catalog`,
            config(key, { search })
        );

        return response.data.data;
    },

    async orders(key, page = 1) {
        const response = await api.get(
            `${base}/purchase-orders`, config(key, { page })
        );

        return response.data;
    },

    async save(key, product, publicId) {
        await initializeCsrf();

        const response = publicId
            ? await api.patch(
                `${base}/products/${publicId}`, product, config(key)
            )
            : await api.post(
                `${base}/products`, product, config(key)
            );

        return response.data.data;
    },

    async archive(key, publicId) {
        await initializeCsrf();

        const response = await api.post(
            `${base}/products/${publicId}/archive`, {}, config(key)
        );

        return response.data.data;
    },
};

export default supplierWorkspaceService;