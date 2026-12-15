import api from "./api";
import initializeCsrf from "./csrfService";

const path = (id) =>
    `/organizations/${encodeURIComponent(id)}`;

async function mutate(method, url, data) {
    await initializeCsrf();

    const response = await api.request({
        method,
        url,
        data,
    });

    return response.data.data;
}

async function paginate(url, page = 1) {
    const response = await api.get(url, {
        params: { page },
    });

    return {
        items: response.data.data,
        meta: response.data.meta,
    };
}

export const organizationService = {
    list(page = 1) {
        return paginate("/organizations", page);
    },

    async show(id) {
        const response = await api.get(path(id));
        return response.data.data;
    },

    create(payload) {
        return mutate("post", "/organizations", payload);
    },

    update(id, payload) {
        return mutate("patch", path(id), payload);
    },

    members(id, page = 1) {
        return paginate(`${path(id)}/members`, page);
    },

    invitations(id, page = 1) {
        return paginate(`${path(id)}/invitations`, page);
    },

    invite(id, email) {
        return mutate(
            "post",
            `${path(id)}/invitations`,
            { email: email.trim() }
        );
    },

    acceptInvitation(token) {
        return mutate(
            "post",
            "/organizations/invitations/accept",
            { token: token.trim() }
        );
    },

    revokeInvitation(id, invitationId) {
        return mutate(
            "delete",
            `${path(id)}/invitations/${encodeURIComponent(invitationId)}`
        );
    },

    updateMemberRole(id, memberId, role) {
        return mutate(
            "patch",
            `${path(id)}/members/${encodeURIComponent(memberId)}/role`,
            {
                membership_role: role,
            }
        );
    },

    removeMember(id, memberId) {
        return mutate(
            "delete",
            `${path(id)}/members/${encodeURIComponent(memberId)}`
        );
    },
};

export default organizationService;