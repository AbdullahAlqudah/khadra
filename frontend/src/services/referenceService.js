import api from "./api";

export const referenceService = {
    async countries() {
        const response = await api.get(
            "/reference/countries"
        );

        return response.data.data;
    },
};

export default referenceService;