import api from "./api";
import initializeCsrf from "./csrfService";

async function mutate(method, url, payload = {}) {
    await initializeCsrf();

    const response = await api.request({
        method,
        url,
        data: payload,
    });

    return response.data;
}

export const authService = {
    login(credentials) {
        return mutate("post", "/auth/login", credentials);
    },

    async me() {
        const response = await api.get("/auth/me");

        return response.data;
    },

    logout() {
        return mutate("post", "/auth/logout");
    },

    registerCustomer(payload) {
        return mutate(
            "post",
            "/auth/register/customer",
            payload
        );
    },

    registerPartner(payload) {
        return mutate(
            "post",
            "/auth/register/partner",
            payload
        );
    },

    challenge(payload) {
        return mutate(
            "post",
            "/auth/two-factor/challenge",
            payload
        );
    },

    resendVerification(email) {
        return mutate(
            "post",
            "/auth/email/resend",
            { email }
        );
    },

    forgotPassword(email) {
        return mutate(
            "post",
            "/auth/forgot-password",
            { email }
        );
    },

    resetPassword(payload) {
        return mutate(
            "post",
            "/auth/reset-password",
            payload
        );
    },

    changePassword(payload) {
        return mutate(
            "post",
            "/auth/change-password",
            payload
        );
    },

    async twoFactorStatus() {
        const response = await api.get(
            "/auth/two-factor/status"
        );

        return response.data;
    },

    setupTwoFactor(payload) {
        return mutate(
            "post",
            "/auth/two-factor/setup",
            payload
        );
    },

    confirmTwoFactor(payload) {
        return mutate(
            "post",
            "/auth/two-factor/confirm",
            payload
        );
    },

    regenerateRecoveryCodes(payload) {
        return mutate(
            "post",
            "/auth/two-factor/recovery-codes",
            payload
        );
    },

    disableTwoFactor(payload) {
        return mutate(
            "delete",
            "/auth/two-factor",
            payload
        );
    },
};

export default authService;