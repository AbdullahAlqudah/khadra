import api from './api';
import { initializeCsrf } from './csrfService';

async function get(path, params = {}) {
    return (await api.get(path, { params })).data.data;
}

async function post(path, payload = {}) {
    await initializeCsrf();

    return (await api.post(path, payload)).data.data;
}

export const operationsService = {
    currencies: () => get('/admin/operations/currencies'),

    adminList: (resource, page = 1) =>
        get(`/admin/operations/${resource}`, { page }),

    create: (resource, payload) =>
        post(`/admin/operations/${resource}`, payload),

    transition: (resource, id, status, expectedStatus) =>
        post(`/admin/operations/${resource}/${id}/transition`, {
            status, ...(['deliveries', 'rentals', 'maintenance'].includes(resource) && expectedStatus ? { expected_status: expectedStatus } : {}),
        }),

    feature: (id, payload) =>
        post(`/admin/operations/plans/${id}/features`, payload),

    revisePlan: (id, payload) => post(`/admin/operations/plans/${id}/revise`, payload),

    planRevisions: (id, page = 1) => get(`/admin/operations/plans/${id}/revision-history`, { page }),

    catalog: (resource, page = 1) =>
        get(`/operations/${resource}`, { page }),

    myRecords: (resource, page = 1) =>
        get(`/my-operations/${resource}`, { page }),

    subscribe: (payload) =>
        post('/my-operations/subscriptions', payload),

    rent: (payload) =>
        post('/my-operations/rentals', payload),

    cancelSubscription: (id) =>
        post(`/my-operations/subscriptions/${id}/cancel`),
};