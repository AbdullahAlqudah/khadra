import api from "./api";

export const appointmentExpertService = {
    async list(requestId, mode, search = "", page = 1) {
        const response = await api.get(
            `/admin/agricultural-appointment-experts/${requestId}`,
            {
                params: {
                    consultation_mode: mode,
                    search: search || undefined,
                    page,
                },
            }
        );

        return response.data.data;
    },
};