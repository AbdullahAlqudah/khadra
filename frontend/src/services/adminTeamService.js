import api from "./api";
import { initializeCsrf } from "./csrfService";

function teamPath(organization) {
    return `/admin/workforce/organizations/${encodeURIComponent(organization)}/teams`;
}

async function paginate(url, params) {
    const { data } = await api.get(url, { params });

    return {
        items: data.data,
        meta: data.meta,
    };
}

export const adminTeamService = {
    employees(organization, params = {}) {
        return paginate("/admin/workforce/employees", {
            ...params,
            organization_public_id: organization,
            status: "active",
        });
    },

    teams(organization, params = {}) {
        return paginate(teamPath(organization), params);
    },

    departments(organization, params = {}) {
        return paginate(
            `${teamPath(organization)}/departments`,
            params
        );
    },

    members(organization, team, params = {}) {
        return paginate(
            `${teamPath(organization)}/${encodeURIComponent(team)}/members`,
            params
        );
    },

    async create(organization, payload) {
        await initializeCsrf();

        const { data } = await api.post(
            teamPath(organization),
            payload
        );

        return data.data;
    },

    async join(organization, team, payload) {
        await initializeCsrf();

        const { data } = await api.post(
            `${teamPath(organization)}/${encodeURIComponent(team)}/members`,
            payload
        );

        return data.data;
    },

    async end(organization, team, member, payload) {
        await initializeCsrf();

        const { data } = await api.patch(
            `${teamPath(organization)}/${encodeURIComponent(team)}/members/${encodeURIComponent(member)}/end`,
            payload
        );

        return data.data;
    },
};