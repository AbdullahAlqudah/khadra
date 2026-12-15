import api from "./api";

const admin = "/admin/agricultural-services";
const customer = "/customer/agricultural-services";
const expert = "/account/agricultural-appointments";

function apiDate(value) {
    const date = new Date(value);

    if (!Number.isFinite(date.getTime())) {
        throw new Error("Invalid appointment date.");
    }

    return date.toISOString().replace(/\.\d{3}Z$/, "+00:00");
}

export const agriculturalAppointmentService = {
    async adminList(requestId, page = 1) {
        const response = await api.get(
            `${admin}/requests/${requestId}/appointments`,
            { params: { page } }
        );

        return response.data.data;
    },

    async propose(requestId, payload) {
        const response = await api.post(
            `${admin}/requests/${requestId}/appointments`,
            {
                ...payload,
                starts_at: apiDate(payload.starts_at),
                ends_at: apiDate(payload.ends_at),
            }
        );

        return response.data.data;
    },

    async customerList(requestId, page = 1) {
        const response = await api.get(
            `${customer}/requests/${requestId}/appointments`,
            { params: { page } }
        );

        return response.data.data;
    },

    async expertList(page = 1) {
        const response = await api.get(expert, {
            params: { page },
        });

        return response.data.data;
    },

    async respond(appointmentId, decision, scope = "expert") {
        const paths = {
            customer: `${customer}/appointments`,
            expert,
        };

        if (!Object.hasOwn(paths, scope)) {
            throw new Error("Invalid consent scope.");
        }

        if (!["confirmed", "declined"].includes(decision)) {
            throw new Error("Invalid consent decision.");
        }

        const response = await api.post(
            `${paths[scope]}/${appointmentId}/respond`,
            { decision }
        );

        return response.data.data;
    },

    async cancel(appointmentId, scope = "customer") {
        const paths = {
            customer: `${customer}/appointments`,
            admin: `${admin}/appointments`,
            expert,
        };

        if (!Object.hasOwn(paths, scope)) {
            throw new Error("Invalid appointment scope.");
        }

        const response = await api.post(
            `${paths[scope]}/${appointmentId}/cancel`
        );

        return response.data.data;
    },
};