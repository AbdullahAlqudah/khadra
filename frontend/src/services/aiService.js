import api from './api';
import { initializeCsrf } from './csrfService';

const unwrap = (response) => response.data.data;

export const aiService = {
    status: () =>
        api.get('/ai/status').then(unwrap),

    conversations: (page = 1) =>
        api.get('/ai/conversations', { params: { page } }).then(unwrap),

    createConversation: (payload) =>
        api.post('/ai/conversations', payload).then(unwrap),

    messages: (id, page = 1) =>
        api.get(`/ai/conversations/${id}/messages`, {
            params: { page },
        }).then(unwrap),

    send: async (id, payload) => {
        await initializeCsrf();
        return api.post(`/ai/conversations/${id}/messages`, payload, { timeout: 65000 }).then(unwrap);
    },

    archive: (id) =>
        api.post(`/ai/conversations/${id}/archive`).then(unwrap),

    diagnoses: (page = 1) =>
        api.get('/ai/diagnoses', { params: { page } }).then(unwrap),

    createDiagnosis: async (payload) => {
        await initializeCsrf();
        return api.post('/ai/diagnoses', payload).then(unwrap);
    },

    analyze: async (id, payload) => {
        await initializeCsrf();
        return api.post(`/ai/diagnoses/${id}/analyze`, payload, { timeout: 75000 }).then(unwrap);
    },

    attempts: (id) =>
        api.get(`/ai/diagnoses/${id}/attempts`).then(unwrap),

    diagnosis: (id) =>
        api.get(`/ai/diagnoses/${id}`).then(unwrap),

    image: async (id) => {
        const response = await api.get(`/ai/diagnoses/${id}/image`, {
            responseType: 'blob',
        });

        return response.data;
    },

    overview: () =>
        api.get('/admin/ai/overview').then(unwrap),
};