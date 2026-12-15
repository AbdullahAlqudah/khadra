import api from './api';
import { initializeCsrf } from './csrfService';

export const growingAdvisorService = {
    async recommend(payload) {
        await initializeCsrf();

        const response = await api.post(
            '/agriculture/advisor/recommend',
            payload
        );

        return response.data.data;
    },

    async save(payload) {
        await initializeCsrf();

        const response = await api.post(
            '/agriculture/advisor/sessions',
            payload
        );

        return response.data.data;
    },

    async history(page = 1) {
        const response = await api.get(
            '/agriculture/advisor/sessions',
            { params: { page } }
        );

        return response.data.data;
    },
};