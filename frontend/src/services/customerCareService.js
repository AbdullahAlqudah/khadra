import api from './api';
import { initializeCsrf } from './csrfService';

const prefix = admin =>
    admin ? '/admin/customer-care' : '/my-customer-care';

async function get(path, params = {}) {
    return (await api.get(path, { params })).data.data;
}

async function post(path, payload) {
    await initializeCsrf();
    return (await api.post(path, payload)).data.data;
}

export const customerCareService = {
    list: (admin, resource, page = 1, filters = {}) =>
        get(`${prefix(admin)}/${resource}`, { page, ...filters }),

    create: (admin, resource, payload) =>
        post(`${prefix(admin)}/${resource}`, payload),

    transition: (resource, id, payload) =>
        post(`/admin/customer-care/${resource}/${id}/transition`, payload),

    ticket: (admin, id, page = 1) =>
        get(`${prefix(admin)}/tickets/${id}`, { page }),

    summary: () => get('/admin/customer-care/tickets/queue-summary'),

    triage: (id, payload) => post(`/admin/customer-care/tickets/${id}/triage`, payload),

    inbox: (admin, page, unread) => get(`${prefix(admin)}/notifications`, { page, unread: unread ? 1 : 0 }),

    markRead: (admin, id) => post(id === 'all' ? `${prefix(admin)}/notifications/read-all` : `${prefix(admin)}/notifications/${id}/read`, {}),

    reply: (admin, id, payload) =>
        post(`${prefix(admin)}/tickets/${id}/messages`, payload),
};