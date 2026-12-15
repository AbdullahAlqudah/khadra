import api from "./api";

const base = "/admin/agricultural-appointment-audit";

export const appointmentAuditService = {
    async list(appointmentId, page = 1) {
        const response = await api.get(
            `${base}/${appointmentId}`,
            { params: { page } }
        );

        return response.data.data;
    },
};