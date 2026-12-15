import api from "./api";
import initializeCsrf from "./csrfService";

const base = "/verification/requests";

const requestPath = (publicId) =>
    `${base}/${encodeURIComponent(publicId)}`;

async function mutate(method, url, data) {
    await initializeCsrf();

    const response = await api.request({
        method,
        url,
        data,
    });

    return response.data.data;
}

export const verificationService = {
    async list(cursor = null, filters = {}) {
        const response = await api.get(base, {
            params: {
                ...filters,
                ...(cursor ? { cursor } : {}),
            },
        });

        return response.data.data;
    },

    async types() {
        const response = await api.get(
            "/verification/types"
        );

        return response.data.data;
    },

    async show(publicId) {
        const response = await api.get(
            requestPath(publicId)
        );

        return response.data.data;
    },

    create(payload) {
        return mutate("post", base, {
            verification_type: payload.verification_type,

            target_type: payload.target_type,

            target_public_id: payload.target_public_id,

            applicant_notes:
                payload.applicant_notes?.trim() || null,
        });
    },

    submit(publicId) {
        return mutate(
            "post",
            `${requestPath(publicId)}/submit`
        );
    },

    cancel(publicId) {
        return mutate(
            "post",
            `${requestPath(publicId)}/cancel`
        );
    },

    async documents(publicId) {
        const response = await api.get(
            `${requestPath(publicId)}/documents`
        );

        return response.data.data;
    },

    uploadDocument(publicId, payload) {
        const form = new FormData();

        const allowedFields = [
            "file",
            "document_type",
            "document_number",
            "issuing_authority",
            "issued_at",
            "expires_at",
        ];

        for (const field of allowedFields) {
            const value = payload[field];

            if (
                value !== undefined &&
                value !== null &&
                value !== ""
            ) {
                form.append(field, value);
            }
        }

        return mutate(
            "post",
            `${requestPath(publicId)}/documents`,
            form
        );
    },

    removeDocument(publicId, documentId) {
        return mutate(
            "delete",
            `${requestPath(publicId)}/documents/${encodeURIComponent(documentId)}`
        );
    },

    async downloadDocument(publicId, documentId) {
        const response = await api.get(
            `${requestPath(publicId)}/documents/${encodeURIComponent(documentId)}/download`,
            {
                responseType: "blob",
            }
        );

        return response.data;
    },
};

export default verificationService;