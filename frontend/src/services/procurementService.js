import api from "./api";
import { initializeCsrf } from "./csrfService";

const root = (organization) => `/admin/procurement/organizations/${encodeURIComponent(organization)}`;

export const procurementService = {
    async read(organization, path, params) {
        return (await api.get(`${root(organization)}/${path}`, { params })).data.data;
    },
    async write(organization, path, data) {
        await initializeCsrf();
        return (await api.post(`${root(organization)}/${path}`, data)).data.data;
    },
};
