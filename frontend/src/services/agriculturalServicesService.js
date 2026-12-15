import api from './api';
import { initializeCsrf } from './csrfService';

async function get(path, page = 1) {
    const response = await api.get(path, {
        params: { page },
    });

    return response.data.data;
}

async function write(method, path, payload = {}) {
    await initializeCsrf();

    const response = await api[method](path, payload);

    return response.data.data;
}

const customer = '/customer/agricultural-services';
const admin = '/admin/agricultural-services';
const nursery = '/admin/nursery/batches';

export const agriculturalServicesService = {
    catalog: page => get('/agricultural-services', page),

    myRequests: page => get(`${customer}/requests`, page),

    myDetails: id => get(`${customer}/requests/${id}`),

    request: (id, payload) =>
        write('post', `${customer}/${id}/requests`, payload),

    accept: (id, quote) =>
        write('post', `${customer}/requests/${id}/quotes/${quote}/accept`),

    cancel: id =>
        write('post', `${customer}/requests/${id}/cancel`),

    adminCatalog: page => get(`${admin}/catalog`, page),

    createService: payload =>
        write('post', `${admin}/catalog`, payload),

    updateService: (id, payload) =>
        write('put', `${admin}/catalog/${id}`, payload),

    adminRequests: page => get(`${admin}/requests`, page),

    adminDetails: id => get(`${admin}/requests/${id}`),

    quote: (id, payload) =>
        write('post', `${admin}/requests/${id}/quotes`, payload),

    transition: (id, payload) =>
        write('post', `${admin}/requests/${id}/transition`, payload),

    batches: page => get(nursery, page),

    createBatch: payload =>
        write('post', nursery, payload),

    batchDetails: (id, page = 1) =>
        get(`${nursery}/${id}`, page),

    event: (id, payload) =>
        write('post', `${nursery}/${id}/events`, payload),
};