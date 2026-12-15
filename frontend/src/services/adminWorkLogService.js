import api from "./api";
import { initializeCsrf } from "./csrfService";

function workLogPath(organization, employee) {
    return `/admin/workforce/organizations/${encodeURIComponent(organization)}/employees/${encodeURIComponent(employee)}/work-logs`;
}

export const adminWorkLogService = {
    async records(organization, employee, params = {}) {
        const { data } = await api.get(
            workLogPath(organization, employee),
            { params }
        );

        return {
            items: data.data,
            meta: data.meta,
        };
    },

    async create(organization, employee, payload) {
        await initializeCsrf();

        const { data } = await api.post(
            workLogPath(organization, employee),
            payload
        );

        return data.data;
    },

    async update(organization, employee, workLog, payload) {
        await initializeCsrf();

        const { data } = await api.put(
            `${workLogPath(organization, employee)}/${encodeURIComponent(workLog)}`,
            payload
        );

        return data.data;
    },

    async submit(organization, employee, workLog) {
        await initializeCsrf();

        const { data } = await api.post(
            `${workLogPath(organization, employee)}/${encodeURIComponent(workLog)}/submit`
        );

        return data.data;
    },

    async decision(organization, employee, workLog, payload) {
        await initializeCsrf();

        const { data } = await api.post(
            `${workLogPath(organization, employee)}/${encodeURIComponent(workLog)}/decision`,
            payload
        );

        return data.data;
    },
};