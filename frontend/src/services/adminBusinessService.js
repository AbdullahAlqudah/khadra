import api from "./api";
import { initializeCsrf } from "./csrfService";

async function get(url, params = {}) {
    const response = await api.get(url, { params });

    return response.data.data;
}

async function paginate(url, params = {}) {
    const response = await api.get(url, { params });

    const data = response.data.data;

    if (Array.isArray(data)) {
        return {
            items: data,
            meta: response.data.meta,
        };
    }

    return {
        items: data?.data || data?.items || [],
        meta: data?.meta || {
            current_page: data?.current_page,
            last_page: data?.last_page,
            per_page: data?.per_page,
            total: data?.total,
        },
    };
}

async function post(url, payload = {}) {
    await initializeCsrf();

    const response = await api.post(url, payload);

    return response.data.data;
}

export const adminBusinessService = {

    // Organizations

    organizations(params = {}) {
        return paginate("/admin/organizations", params);
    },

    organization(publicId, params = {}) {
        return get(`/admin/organizations/${publicId}`, params);
    },

    activateOrganization(publicId) {
        return post(
            `/admin/organizations/${publicId}/activate`
        );
    },

    // Partners

    partners(params = {}) {
        return paginate("/admin/partners", params);
    },

    partner(publicId) {
        return get(`/admin/partners/${publicId}`);
    },

    activatePartner(publicId) {
        return post(
            `/admin/partners/${publicId}/activate`
        );
    },

    activateActivity(partnerId, activityId) {
        return post(
            `/admin/partners/${partnerId}/activities/${activityId}/activate`
        );
    },

    // Expert Approvals

    experts(params = {}) {
        return paginate("/admin/expert-profiles", params);
    },

    approveExpert(publicId) {
        return post(
            `/admin/expert-profiles/${publicId}/approve`
        );
    },

    // Verification Administration

    verifications(params = {}) {
        return get(
            "/admin/verification/requests",
            params
        );
    },

    verification(publicId) {
        return get(
            `/admin/verification/requests/${publicId}`
        );
    },

    claimVerification(publicId) {
        return post(
            `/admin/verification/requests/${publicId}/claim`
        );
    },

    releaseVerification(publicId) {
        return post(
            `/admin/verification/requests/${publicId}/release`
        );
    },

    decideVerification(publicId, payload) {
        return post(
            `/admin/verification/requests/${publicId}/decision`,
            payload
        );
    },

    async downloadVerificationDocument(
        publicId,
        documentId
    ) {
        const response = await api.get(
            `/admin/verification/requests/${publicId}/documents/${documentId}/download`,
            {
                responseType: "blob",
            }
        );

        return response.data;
    },
};

export default adminBusinessService;