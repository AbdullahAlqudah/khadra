import api from "./api";

const base =
    "/account/agricultural-appointment-notifications";

export const appointmentNotificationService = {
    async list(page = 1, unreadOnly = false) {
        const response = await api.get(base, {
            params: {
                page,
                unread_only: unreadOnly ? 1 : 0,
            },
        });

        return response.data;
    },

    async markRead(id) {
        const response = await api.post(
            `${base}/${id}/read`
        );

        return response.data;
    },

    async markAllRead() {
        const response = await api.post(
            `${base}/read-all`
        );

        return response.data;
    },
};