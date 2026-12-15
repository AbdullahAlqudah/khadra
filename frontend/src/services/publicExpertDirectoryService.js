import api from "./api";

const base = "/public/experts";

export const publicExpertDirectoryService = {
    async list(filters = {}, signal) {
        const response = await api.get(base, {
            params: filters,
            signal,
        });

        return response.data.data;
    },

    async show(publicId, signal) {
        const response = await api.get(
            `${base}/${encodeURIComponent(publicId)}`,
            { signal }
        );

        return response.data.data;
    },

    async specializations(signal) {
        const response = await api.get(
            `${base}/specializations`,
            { signal }
        );

        return response.data.data;
    },
};