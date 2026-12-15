import api from './api';
import { initializeCsrf } from './csrfService';

async function get(path, params = {}) {
    return (await api.get(path, { params })).data.data;
}

async function write(method, path, payload) {
    await initializeCsrf();
    return (await api[method](path, payload)).data.data;
}

export const platformService = {
    options: () => get('/admin/platform/options'),

    list: (resource, page = 1) =>
        get(`/admin/platform/${resource}`, { page }),

    create: (resource, payload) =>
        write('post', `/admin/platform/${resource}`, payload),

    update: (resource, id, payload) =>
        write('put', `/admin/platform/${resource}/${id}`, payload),

    transition: (resource, id, status) =>
        write('post', `/admin/platform/${resource}/${id}/transition`, { status }),

    report: params =>
        get('/admin/platform/sustainability-report', params),

    publicList: (resource, page = 1) =>
        get(`/content/${resource}`, { page }),

    article: slug =>
        get(`/content/entries/${slug}`),
};