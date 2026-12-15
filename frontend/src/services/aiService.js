import api from './api';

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

    send: (id, message) =>
        api.post(`/ai/conversations/${id}/messages`, {
            message,
        }).then(unwrap),

    archive: (id) =>
        api.post(`/ai/conversations/${id}/archive`).then(unwrap),

    diagnoses: (page = 1) =>
        api.get('/ai/diagnoses', { params: { page } }).then(unwrap),

    createDiagnosis: (payload) =>
        api.post('/ai/diagnoses', payload).then(unwrap),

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